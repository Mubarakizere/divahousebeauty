<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    public const POSITIONS = [
        'hero_main'    => 'Hero Main Slider',
        'hero_side'    => 'Hero Side Banner',
        'category_top' => 'Category Top',
        'mid_page'     => 'Mid Page',
        'footer_above' => 'Above Footer',
    ];

    /**
     * Display banners with KPI metrics, position tabs, search, and status filter.
     */
    public function index(Request $request)
    {
        $search    = trim((string) $request->input('search'));
        $position  = (string) $request->input('position');
        $status    = (string) $request->input('status');
        $positions = self::POSITIONS;
        $now       = now();

        $all = Banner::all(['id', 'position', 'is_active', 'start_date', 'end_date']);

        $stats = [
            'total'       => $all->count(),
            'live'        => $all->filter(fn ($b) => $b->isCurrentlyValid())->count(),
            'scheduled'   => $all->filter(fn ($b) => $b->is_active && $b->start_date && $b->start_date->gt($now))->count(),
            'expired'     => $all->filter(fn ($b) => $b->end_date && $b->end_date->lt($now))->count(),
            'inactive'    => $all->where('is_active', false)->count(),
            'by_position' => $all->groupBy('position')->map->count()->all(),
        ];

        $banners = Banner::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%' . $search . '%')
                        ->orWhere('title', 'like', '%' . $search . '%')
                        ->orWhere('subtitle', 'like', '%' . $search . '%');
                });
            })
            ->when(array_key_exists($position, $positions), fn ($q) => $q->where('position', $position))
            ->when($status === 'live', fn ($q) => $q->active())
            ->when($status === 'scheduled', fn ($q) => $q->where('is_active', true)->whereNotNull('start_date')->where('start_date', '>', $now))
            ->when($status === 'expired', fn ($q) => $q->whereNotNull('end_date')->where('end_date', '<', $now))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('position')
            ->ordered()
            ->get();

        return view('admin.banners.index', compact(
            'banners',
            'positions',
            'stats',
            'search',
            'position',
            'status'
        ));
    }

    /**
     * Show the form for creating a new banner.
     */
    public function create()
    {
        $positions = self::POSITIONS;

        return view('admin.banners.create', compact('positions'));
    }

    /**
     * Store a newly created banner.
     */
    public function store(Request $request)
    {
        $validated = $this->validateBanner($request, isCreate: true);

        try {
            $validated['image']     = $request->file('image')->store('banners', 'public');
            $validated['is_active'] = $request->boolean('is_active');
            $validated['order']     = $validated['order'] ?? 0;

            Banner::create($validated);

            return redirect()->route('admin.banners.index')
                ->with('success', 'Banner created successfully.');
        } catch (\Throwable $e) {
            \Log::error('Banner Store Failed', ['error' => $e->getMessage()]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create banner: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing a banner.
     */
    public function edit(Banner $banner)
    {
        $positions = self::POSITIONS;

        return view('admin.banners.edit', compact('banner', 'positions'));
    }

    /**
     * Update the specified banner.
     */
    public function update(Request $request, Banner $banner)
    {
        $validated = $this->validateBanner($request, isCreate: false);

        if ($request->hasFile('image')) {
            if ($banner->image && Storage::disk('public')->exists($banner->image)) {
                Storage::disk('public')->delete($banner->image);
            }

            $validated['image'] = $request->file('image')->store('banners', 'public');
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['order']     = $validated['order'] ?? $banner->order;

        $banner->update($validated);

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner updated successfully.');
    }

    /**
     * Toggle active status of a banner.
     */
    public function toggle(Banner $banner)
    {
        $banner->update(['is_active' => !$banner->is_active]);

        $status = $banner->is_active ? 'activated' : 'paused';

        return back()->with('success', "Banner \"{$banner->name}\" {$status}.");
    }

    /**
     * Bulk activate, deactivate, or delete banners.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:banners,id'],
        ]);

        $banners = Banner::whereIn('id', $validated['ids'])->get();
        $count   = $banners->count();

        if ($validated['action'] === 'activate') {
            Banner::whereIn('id', $validated['ids'])->update(['is_active' => true]);
            return back()->with('success', "{$count} banner(s) activated.");
        }

        if ($validated['action'] === 'deactivate') {
            Banner::whereIn('id', $validated['ids'])->update(['is_active' => false]);
            return back()->with('success', "{$count} banner(s) paused.");
        }

        foreach ($banners as $banner) {
            if ($banner->image && Storage::disk('public')->exists($banner->image)) {
                Storage::disk('public')->delete($banner->image);
            }
            $banner->delete();
        }

        return back()->with('success', "{$count} banner(s) deleted.");
    }

    /**
     * Remove the specified banner.
     */
    public function destroy(Banner $banner)
    {
        if ($banner->image && Storage::disk('public')->exists($banner->image)) {
            Storage::disk('public')->delete($banner->image);
        }

        $banner->delete();

        return redirect()->route('admin.banners.index')
            ->with('success', 'Banner deleted successfully.');
    }

    private function validateBanner(Request $request, bool $isCreate): array
    {
        $imageRule = ($isCreate ? 'required|' : 'nullable|') . 'image|mimes:jpeg,png,jpg,webp|max:30720';

        $rules = [
            'name'       => 'required|string|max:255',
            'position'   => 'required|in:hero_main,hero_side,category_top,mid_page,footer_above',
            'image'      => $imageRule,
            'link'       => 'nullable|string|max:255',
            'link_text'  => 'nullable|string|max:50',
            'title'      => 'nullable|string|max:255',
            'subtitle'   => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date'   => $request->filled('start_date') ? 'nullable|date|after_or_equal:start_date' : 'nullable|date',
            'order'      => 'nullable|integer|min:0',
            'target'     => 'required|in:_self,_blank',
        ];

        return $request->validate($rules);
    }
}
