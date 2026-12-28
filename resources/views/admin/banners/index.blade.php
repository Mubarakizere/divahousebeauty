@extends('layouts.dashboard')

@section('title', 'Promotional Banners')

@section('content')
<div x-data="bannersIndex({{ $banners->pluck('id')->toJson() }})"
     @keydown.window.escape="deleteModal.open = false"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Promotional Banners</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($banners->count()) }} showing
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Manage homepage hero slides, promotional slots, display ordering, and campaign windows.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.coupons.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-ticket-alt text-[11px] text-stone-400"></i>
                <span>Coupons</span>
            </a>
            <a href="{{ route('admin.banners.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                <span>New Banner</span>
            </a>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-check text-emerald-600"></i><span>{{ session('success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
            <div class="flex items-center gap-2"><i class="fas fa-circle-exclamation text-rose-600"></i><span>{{ session('error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800"><i class="fas fa-times"></i></button>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <a href="{{ route('admin.banners.index') }}"
           class="bg-white border {{ $status === '' && $position === '' ? 'border-[#111315] ring-1 ring-[#111315]/10' : 'border-stone-200/90 hover:border-stone-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Banners</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</div>
        </a>

        <a href="{{ route('admin.banners.index', array_merge(request()->except('status'), ['status' => 'live'])) }}"
           class="bg-white border {{ $status === 'live' ? 'border-emerald-500 ring-1 ring-emerald-500/20' : 'border-stone-200/90 hover:border-emerald-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Live Now</div>
            <div class="mt-1.5 text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['live']) }}</div>
        </a>

        <a href="{{ route('admin.banners.index', array_merge(request()->except('status'), ['status' => 'scheduled'])) }}"
           class="bg-white border {{ $status === 'scheduled' ? 'border-[#C5A059] ring-1 ring-[#C5A059]/20' : 'border-stone-200/90 hover:border-[#C5A059]' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Scheduled</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#9A7838] tabular-nums">{{ number_format($stats['scheduled']) }}</div>
        </a>

        <a href="{{ route('admin.banners.index', array_merge(request()->except('status'), ['status' => 'expired'])) }}"
           class="bg-white border {{ $status === 'expired' ? 'border-rose-400 ring-1 ring-rose-400/20' : 'border-stone-200/90 hover:border-rose-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Expired</div>
            <div class="mt-1.5 text-xl font-display font-bold text-rose-600 tabular-nums">{{ number_format($stats['expired']) }}</div>
        </a>

        <a href="{{ route('admin.banners.index', array_merge(request()->except('status'), ['status' => 'inactive'])) }}"
           class="col-span-2 lg:col-span-1 bg-white border {{ $status === 'inactive' ? 'border-[#111315] ring-1 ring-[#111315]/10' : 'border-stone-200/90 hover:border-stone-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Paused</div>
            <div class="mt-1.5 text-xl font-display font-bold text-stone-600 tabular-nums">{{ number_format($stats['inactive']) }}</div>
        </a>
    </div>

    {{-- Position Filter Tabs + Search --}}
    <div class="bg-white border border-stone-200/90 rounded-xl p-4 space-y-3.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('admin.banners.index', request()->except('position')) }}"
               class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-medium transition-colors {{ $position === '' ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/80' }}">
                <span>All Slots</span>
                <span class="px-1.5 py-0.5 rounded bg-black/10 text-[10px] tabular-nums">{{ $stats['total'] }}</span>
            </a>
            @foreach($positions as $key => $label)
                <a href="{{ route('admin.banners.index', array_merge(request()->query(), ['position' => $key])) }}"
                   class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-medium transition-colors {{ $position === $key ? 'bg-[#111315] text-[#C5A059]' : 'bg-stone-100 text-stone-700 hover:bg-stone-200/80' }}">
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-black/10 text-[10px] tabular-nums">{{ $stats['by_position'][$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.banners.index') }}" class="flex flex-col sm:flex-row gap-3">
            @if($position !== '')
                <input type="hidden" name="position" value="{{ $position }}">
            @endif
            <div class="flex-1 relative">
                <i class="fas fa-search text-xs text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search banner name, headline, or subtitle..."
                       class="w-full h-9 pl-9 pr-3 rounded-lg border border-stone-200 text-xs text-[#111315] placeholder:text-stone-400 focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
            </div>

            <select name="status"
                    onchange="this.form.submit()"
                    class="sm:w-44 h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                <option value="">All Statuses</option>
                <option value="live" {{ $status === 'live' ? 'selected' : '' }}>Live Now</option>
                <option value="scheduled" {{ $status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Paused</option>
            </select>

            <button type="submit"
                    class="h-9 px-4 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                Filter
            </button>

            @if($search !== '' || $position !== '' || $status !== '')
                <a href="{{ route('admin.banners.index') }}"
                   class="h-9 px-3 inline-flex items-center justify-center rounded-lg border border-stone-200 hover:bg-stone-50 text-xs text-stone-600"
                   title="Reset">
                    <i class="fas fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>

    {{-- Bulk Action Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         x-transition
         class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#111315] text-white px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-md bg-[#C5A059] text-[#111315] font-bold tabular-nums"
                  x-text="selectedIds.length"></span>
            <span>banner(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-stone-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form method="POST" action="{{ route('admin.banners.bulk') }}" class="flex flex-wrap items-center gap-2">
            @csrf
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>

            <button type="submit" name="action" value="activate"
                    class="h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium">
                Activate
            </button>
            <button type="submit" name="action" value="deactivate"
                    class="h-8 px-3 rounded-lg bg-stone-700 hover:bg-stone-600 text-white text-xs font-medium">
                Pause
            </button>
            <button type="submit" name="action" value="delete"
                    onclick="return confirm('Delete all selected banners and their image files?');"
                    class="h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">
                Delete
            </button>
        </form>
    </div>

    {{-- Banners Grid --}}
    @if($banners->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($banners as $banner)
                @php
                    $now = now();
                    if (!$banner->is_active) {
                        $badgeText = 'Paused';
                        $badgeClass = 'bg-stone-900/80 text-stone-200';
                    } elseif ($banner->end_date && $banner->end_date->lt($now)) {
                        $badgeText = 'Expired';
                        $badgeClass = 'bg-rose-600 text-white';
                    } elseif ($banner->start_date && $banner->start_date->gt($now)) {
                        $badgeText = 'Scheduled';
                        $badgeClass = 'bg-amber-500 text-[#111315]';
                    } elseif ($banner->end_date && $now->copy()->addDays(7)->gte($banner->end_date)) {
                        $badgeText = 'Expiring Soon';
                        $badgeClass = 'bg-amber-600 text-white';
                    } else {
                        $badgeText = 'Live';
                        $badgeClass = 'bg-emerald-600 text-white';
                    }
                @endphp

                <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden flex flex-col justify-between hover:border-stone-300 transition-colors"
                     :class="selectedIds.includes({{ $banner->id }}) ? 'ring-2 ring-[#C5A059] border-[#C5A059]' : ''">
                    <div>
                        {{-- 16:9 Image Container --}}
                        <div class="relative aspect-video bg-[#0F1115] overflow-hidden">
                            @if($banner->image_url)
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->name }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-stone-500">
                                    <i class="fas fa-image text-2xl"></i>
                                </div>
                            @endif

                            <div class="absolute top-3 left-3 flex items-center gap-2">
                                <input type="checkbox"
                                       value="{{ $banner->id }}"
                                       :checked="selectedIds.includes({{ $banner->id }})"
                                       @change="toggleOne({{ $banner->id }})"
                                       class="w-4 h-4 rounded border-white/60 bg-white/90 text-[#111315] focus:ring-[#C5A059] shadow">
                                <span class="px-2 py-0.5 rounded-md bg-[#0F1115]/80 text-[#C5A059] text-[10px] font-semibold backdrop-blur-xs">
                                    {{ $banner->position_name }}
                                </span>
                            </div>

                            <div class="absolute top-3 right-3 flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold shadow-sm {{ $badgeClass }}">
                                    {{ $badgeText }}
                                </span>
                            </div>

                            <div class="absolute bottom-2.5 right-3">
                                <span class="px-2 py-0.5 rounded bg-black/70 text-white font-mono text-[10px] tabular-nums">
                                    Order #{{ $banner->order }}
                                </span>
                            </div>
                        </div>

                        {{-- Card Body --}}
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-display font-bold text-[#111315] truncate">{{ $banner->name }}</h3>
                            </div>

                            @if($banner->title)
                                <p class="text-xs font-medium text-stone-700 line-clamp-1">{{ $banner->title }}</p>
                            @endif
                            @if($banner->subtitle)
                                <p class="text-[11px] text-stone-500 line-clamp-2">{{ $banner->subtitle }}</p>
                            @endif

                            <div class="flex flex-wrap items-center gap-3 pt-1 text-[11px] text-stone-500">
                                @if($banner->link_text)
                                    <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-700 font-medium">CTA: {{ $banner->link_text }}</span>
                                @endif
                                @if($banner->start_date || $banner->end_date)
                                    <span class="tabular-nums">
                                        <i class="far fa-calendar mr-1 text-stone-400"></i>
                                        {{ $banner->start_date?->format('M d') ?? 'Now' }} → {{ $banner->end_date?->format('M d, Y') ?? 'Ongoing' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Card Footer Actions --}}
                    <div class="px-4 py-3 bg-[#F7F7F5]/70 border-t border-stone-100 flex items-center justify-between gap-2">
                        <form action="{{ route('admin.banners.toggle', $banner) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border text-[11px] font-medium transition-colors {{ $banner->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-stone-200 bg-white text-stone-700 hover:bg-stone-100' }}">
                                <i class="fas {{ $banner->is_active ? 'fa-pause' : 'fa-play' }} text-[9px]"></i>
                                <span>{{ $banner->is_active ? 'Pause' : 'Enable' }}</span>
                            </button>
                        </form>

                        <div class="flex items-center gap-1.5">
                            @if($banner->link)
                                <a href="{{ $banner->link }}" target="{{ $banner->target }}"
                                   title="Open destination link"
                                   class="w-7 h-7 inline-flex items-center justify-center rounded-md border border-stone-200 bg-white text-stone-500 hover:text-[#111315] text-[10px]">
                                    <i class="fas fa-arrow-up-right-from-square"></i>
                                </a>
                            @endif
                            <a href="{{ route('admin.banners.edit', $banner) }}"
                               class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-stone-200 bg-white hover:bg-stone-100 text-[11px] font-medium text-stone-700">
                                <i class="fas fa-pen text-[10px] text-stone-400"></i>
                                <span>Edit</span>
                            </a>
                            <button type="button"
                                    @click="deleteModal = { open: true, name: @js($banner->name), action: @js(route('admin.banners.destroy', $banner)) }"
                                    class="w-7 h-7 inline-flex items-center justify-center rounded-md border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 text-[11px]">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl py-14 px-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto">
                <i class="fas fa-images text-lg"></i>
            </div>
            <h2 class="text-sm font-display font-bold text-[#111315]">No banners found</h2>
            <p class="text-xs text-stone-500">Create a promotional banner for your storefront hero or landing slots.</p>
            <div>
                <a href="{{ route('admin.banners.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#111315] text-white text-xs font-medium">
                    <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                    <span>Create Banner</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    <div x-show="deleteModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="deleteModal.open = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="text-sm font-display font-bold text-[#111315]">Delete Banner</h3>
                <button type="button" @click="deleteModal.open = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 text-xs text-stone-600">
                Permanently delete banner <strong class="text-[#111315]" x-text="deleteModal.name"></strong> and its uploaded image?
            </div>
            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button" @click="deleteModal.open = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <form :action="deleteModal.action" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-8 px-3.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">
                        Delete Banner
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function bannersIndex(pageIds) {
    return {
        pageIds: pageIds || [],
        selectedIds: [],
        deleteModal: { open: false, name: '', action: '' },
        toggleOne(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        },
    };
}
</script>
@endpush
