<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    /**
     * Display coupons with KPI metrics, filters, sorting, and usage counts.
     */
    public function index(Request $request)
    {
        Coupon::ensureSchema();

        $search = trim((string) $request->input('search'));
        $status = (string) $request->input('status');
        $type   = (string) $request->input('type');
        $sort   = (string) $request->input('sort', 'latest');
        $now    = now();

        $canCountUsages = Coupon::hasUsageTracking();
        $hasStartsAt    = Schema::hasColumn('coupons', 'starts_at');
        $hasExpiresAt   = Schema::hasColumn('coupons', 'expires_at');
        $hasTimesUsed   = Schema::hasColumn('coupons', 'times_used');
        $hasDescription = Schema::hasColumn('coupons', 'description');

        $all = Coupon::query()
            ->when($canCountUsages, fn ($q) => $q->withCount('usages'))
            ->get();

        $stats = [
            'total' => $all->count(),
            'active' => $all->filter(function ($c) use ($now) {
                if (!$c->is_active) return false;
                if ($c->starts_at && $c->starts_at->gt($now)) return false;
                if ($c->expires_at && $c->expires_at->lt($now)) return false;
                $used = max((int) ($c->usages_count ?? 0), (int) ($c->times_used ?? 0));
                if ($c->usage_limit && $used >= $c->usage_limit) return false;
                return true;
            })->count(),
            'scheduled' => $all->filter(fn ($c) => $c->is_active && $c->starts_at && $c->starts_at->gt($now))->count(),
            'expired' => $all->filter(fn ($c) => $c->expires_at && $c->expires_at->lt($now))->count(),
            'redemptions' => $all->sum(fn ($c) => max((int) ($c->usages_count ?? 0), (int) ($c->times_used ?? 0))),
        ];

        $query = Coupon::query()
            ->when($canCountUsages, fn ($q) => $q->withCount('usages'))
            ->when($search !== '', function ($q) use ($search, $hasDescription) {
                $q->where(function ($sub) use ($search, $hasDescription) {
                    $sub->where('code', 'like', '%' . $search . '%');
                    if ($hasDescription) {
                        $sub->orWhere('description', 'like', '%' . $search . '%');
                    }
                });
            })
            ->when(in_array($type, ['percentage', 'fixed', 'free_shipping'], true), function ($q) use ($type) {
                $q->where('type', $type);
            })
            ->when($status === 'active', function ($q) use ($now, $hasStartsAt, $hasExpiresAt) {
                $q->where('is_active', true);
                if ($hasStartsAt) {
                    $q->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now));
                }
                if ($hasExpiresAt) {
                    $q->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>=', $now));
                }
            })
            ->when($status === 'scheduled' && $hasStartsAt, fn ($q) => $q->where('is_active', true)->whereNotNull('starts_at')->where('starts_at', '>', $now))
            ->when($status === 'expired' && $hasExpiresAt, fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<', $now))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false));

        switch ($sort) {
            case 'code_asc':
                $query->orderBy('code');
                break;
            case 'most_used':
                if ($canCountUsages) {
                    $query->orderByDesc('usages_count');
                }
                if ($hasTimesUsed) {
                    $query->orderByDesc('times_used');
                }
                $query->latest();
                break;
            case 'expiring_soon':
                if ($hasExpiresAt) {
                    $query->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC')
                        ->orderBy('expires_at', 'asc');
                } else {
                    $query->latest();
                }
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $coupons */
        $coupons = $query->paginate(12)->withQueryString();

        return view('admin.coupons.index', compact(
            'coupons',
            'stats',
            'search',
            'status',
            'type',
            'sort'
        ));
    }

    /**
     * Show create form.
     */
    public function create()
    {
        Coupon::ensureSchema();

        return view('admin.coupons.create');
    }

    /**
     * Store new coupon.
     */
    public function store(Request $request)
    {
        Coupon::ensureSchema();
        $validated = $this->validateCoupon($request);

        Coupon::create($this->filterExistingColumns($validated));

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon {$validated['code']} created successfully.");
    }

    /**
     * Show edit form.
     */
    public function edit(Coupon $coupon)
    {
        Coupon::ensureSchema();

        if (Coupon::hasUsageTracking()) {
            $coupon->loadCount('usages');
            try {
                $recentUsages = $coupon->usages()->with('user:id,name,email')->latest()->take(8)->get();
            } catch (\Throwable $e) {
                $recentUsages = collect();
            }
        } else {
            $recentUsages = collect();
        }

        return view('admin.coupons.edit', compact('coupon', 'recentUsages'));
    }

    /**
     * Update coupon.
     */
    public function update(Request $request, Coupon $coupon)
    {
        Coupon::ensureSchema();
        $validated = $this->validateCoupon($request, $coupon);

        $coupon->update($this->filterExistingColumns($validated));

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon {$coupon->code} updated successfully.");
    }

    /**
     * Delete coupon.
     */
    public function destroy(Coupon $coupon)
    {
        $code = $coupon->code;
        $coupon->delete();

        return redirect()->route('admin.coupons.index')
            ->with('success', "Coupon {$code} deleted successfully.");
    }

    /**
     * Toggle active status.
     */
    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => !$coupon->is_active]);

        $status = $coupon->is_active ? 'activated' : 'paused';

        return back()->with('success', "Coupon {$coupon->code} {$status} successfully.");
    }

    /**
     * Bulk activate, deactivate, or delete coupons.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:coupons,id'],
        ]);

        $query = Coupon::whereIn('id', $validated['ids']);
        $count = count($validated['ids']);

        if ($validated['action'] === 'activate') {
            $query->update(['is_active' => true]);
            return back()->with('success', "{$count} coupon(s) activated.");
        }

        if ($validated['action'] === 'deactivate') {
            $query->update(['is_active' => false]);
            return back()->with('success', "{$count} coupon(s) paused.");
        }

        $query->delete();
        return back()->with('success', "{$count} coupon(s) deleted.");
    }

    /**
     * Shared validation and payload normalization for store & update.
     */
    private function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'type' => ['required', 'in:percentage,fixed,free_shipping'],
            'value' => [
                Rule::requiredIf($request->input('type') !== 'free_shipping'),
                'nullable',
                'numeric',
                'min:0',
                Rule::when($request->input('type') === 'percentage', ['max:100']),
            ],
            'min_order_amount'     => ['nullable', 'numeric', 'min:0'],
            'max_discount'         => ['nullable', 'numeric', 'min:0'],
            'usage_limit'          => ['nullable', 'integer', 'min:1'],
            'usage_limit_per_user' => ['required', 'integer', 'min:1'],
            'starts_at'            => ['nullable', 'date'],
            'expires_at'           => [
                'nullable',
                'date',
                Rule::when($request->filled('starts_at'), ['after:starts_at']),
            ],
            'description'          => ['nullable', 'string', 'max:500'],
        ]);

        $validated['code']      = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['value']     = $validated['type'] === 'free_shipping'
            ? 0
            : (float) ($validated['value'] ?? 0);

        if ($validated['type'] !== 'percentage') {
            $validated['max_discount'] = null;
        }

        return $validated;
    }

    /**
     * Guard against un-migrated columns if runtime DDL was disallowed.
     */
    private function filterExistingColumns(array $data): array
    {
        try {
            $columns = Schema::getColumnListing('coupons');
            if (!empty($columns)) {
                return array_intersect_key($data, array_flip($columns));
            }
        } catch (\Throwable $e) {
            // Fall back to full payload
        }

        return $data;
    }
}
