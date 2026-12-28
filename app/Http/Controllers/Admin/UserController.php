<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    private const EXCLUDED_ORDER_STATUSES = ['cancelled', 'failed', 'refunded'];

    /**
     * Display users with segmentation, search, sorting, and stats.
     */
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);
        $users = $query->paginate(15)->withQueryString();

        $allUsers = User::withCount('orders')->get(['id', 'role', 'google_id', 'created_at']);
        $customers = $allUsers->where('role', 'customer');

        $stats = [
            'total_users' => $allUsers->count(),
            'customers' => $customers->count(),
            'admins' => $allUsers->where('role', 'admin')->count(),
            'active_buyers' => $customers->where('orders_count', '>', 0)->count(),
            'zero_orders' => $customers->where('orders_count', 0)->count(),
            'google_users' => Schema::hasColumn('users', 'google_id')
                ? $allUsers->whereNotNull('google_id')->count()
                : 0,
            'new_this_month' => $allUsers->filter(fn ($u) => $u->created_at && $u->created_at->isCurrentMonth())->count(),
        ];

        $tabCounts = [
            'all' => $stats['total_users'],
            'buyers' => $stats['active_buyers'],
            'no_orders' => $stats['zero_orders'],
            'admins' => $stats['admins'],
            'google' => $stats['google_users'],
        ];

        // Determine active filter tab (keep ?filter=no_orders backward compatible)
        $filter = (string) $request->input('filter', 'all');
        if ($filter === '') {
            $filter = 'all';
        }

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $stats,
            'tabCounts' => $tabCounts,
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'filter' => $filter,
                'role' => (string) $request->input('role', ''),
                'sort' => (string) $request->input('sort', 'latest'),
            ],
        ]);
    }

    /**
     * Show 360 customer/user profile with orders, addresses, and reviews.
     */
    public function show(User $user)
    {
        $user->loadCount(['orders', 'reviews', 'wishlists']);

        $orders = $user->orders()
            ->with('items.product')
            ->latest()
            ->limit(15)
            ->get();

        $validOrders = $orders->reject(fn ($o) => in_array($o->status, self::EXCLUDED_ORDER_STATUSES, true));
        $lifetimeSpend = (float) $user->orders()
            ->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES)
            ->sum('total');
        $paidOrdersCount = $user->orders()->where('is_paid', true)->count();

        $addresses = Schema::hasTable('addresses') ? $user->addresses()->orderByDesc('is_default')->get() : collect();
        $reviews = Schema::hasTable('reviews')
            ? $user->reviews()->with('product:id,name,slug')->latest()->limit(10)->get()
            : collect();

        return view('admin.users.show', [
            'user' => $user,
            'orders' => $orders,
            'addresses' => $addresses,
            'reviews' => $reviews,
            'lifetimeSpend' => $lifetimeSpend,
            'paidOrdersCount' => $paidOrdersCount,
            'avgOrderValue' => $validOrders->count() > 0 ? round($validOrders->avg('total'), 0) : 0,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:admin,customer'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];

        $validated = $request->validate($rules);

        $attrs = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ];
        if (Schema::hasColumn('users', 'phone') && array_key_exists('phone', $validated)) {
            $attrs['phone'] = $validated['phone'];
        }

        $user = User::create($attrs);

        $this->safeSyncRole($user, $validated['role']);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:admin,customer'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (auth()->id() === $user->id && $validated['role'] !== 'admin') {
            return back()->withInput()->with('error', 'You cannot remove your own admin role.');
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];

        if (Schema::hasColumn('users', 'phone') && array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $this->safeSyncRole($user, $validated['role']);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'You cannot delete yourself!');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Bulk delete selected non-admin/non-self users (useful for cleaning spam zero-order signups).
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'action' => ['required', 'in:delete,export'],
        ]);

        $ids = $validated['user_ids'];

        if ($validated['action'] === 'export') {
            return $this->exportCsv($request, $ids);
        }

        $deletable = User::whereIn('id', $ids)
            ->where('id', '!=', auth()->id())
            ->where('role', '!=', 'admin')
            ->get();

        $count = $deletable->count();
        foreach ($deletable as $u) {
            $u->delete();
        }

        return back()->with('success', "Deleted {$count} customer account(s). Admin and current user accounts were protected.");
    }

    /**
     * Export filtered or selected users to CSV.
     */
    public function exportCsv(Request $request, ?array $selectedIds = null): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request);
        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        }
        $users = $query->get();

        $filename = 'diva-house-users-' . now()->format('Y-m-d-His') . '.csv';

        return response()->stream(function () use ($users) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Email', 'Role', 'Orders Count', 'Lifetime Spend (RWF)', 'Auth Type', 'Joined At']);

            foreach ($users as $u) {
                fputcsv($out, [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->role,
                    $u->orders_count ?? 0,
                    (float) ($u->total_spent ?? 0),
                    $u->google_id ? 'Google' : 'Email/Password',
                    $u->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $filter = (string) $request->input('filter', 'all');
        $role = (string) $request->input('role', '');
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'latest');

        $query = User::query()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($q) {
                $q->whereNotIn('status', self::EXCLUDED_ORDER_STATUSES);
            }], 'total');

        if ($filter === 'no_orders') {
            $query->doesntHave('orders')->where('role', 'customer');
        } elseif ($filter === 'buyers') {
            $query->has('orders')->where('role', 'customer');
        } elseif ($filter === 'admins') {
            $query->where('role', 'admin');
        } elseif ($filter === 'google' && Schema::hasColumn('users', 'google_id')) {
            $query->whereNotNull('google_id');
        }

        if (in_array($role, ['admin', 'customer'], true)) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                if (Schema::hasColumn('users', 'phone')) {
                    $q->orWhere('phone', 'like', "%{$search}%");
                }
                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        match ($sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'orders_desc' => $query->orderBy('orders_count', 'desc'),
            'spend_desc' => $query->orderByRaw('COALESCE(total_spent, 0) DESC'),
            'name_asc' => $query->orderBy('name', 'asc'),
            default => $query->latest(),
        };

        return $query;
    }

    private function safeSyncRole(User $user, string $role): void
    {
        try {
            if (Schema::hasTable('roles')) {
                \Spatie\Permission\Models\Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
                $user->syncRoles([$role]);
            }
        } catch (\Throwable $e) {
            // Keep user role updates working even if Spatie roles aren't initialized
        }
    }
}
