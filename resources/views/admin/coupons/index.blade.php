@extends('layouts.dashboard')

@section('title', 'Coupons & Discounts')

@section('content')
<div x-data="couponsIndex({{ $coupons->pluck('id')->toJson() }})"
     @keydown.window.escape="deleteModal.open = false"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Coupons &amp; Discounts</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($coupons->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Launch percentage drops, fixed RWF vouchers, free-shipping codes, and monitor redemptions.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.banners.index') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-images text-[11px] text-stone-400"></i>
                <span>Banners</span>
            </a>
            <a href="{{ route('admin.coupons.create') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                <span>New Coupon</span>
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
        <a href="{{ route('admin.coupons.index') }}"
           class="bg-white border {{ $status === '' ? 'border-[#111315] ring-1 ring-[#111315]/10' : 'border-stone-200/90 hover:border-stone-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Codes</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total']) }}</div>
        </a>

        <a href="{{ route('admin.coupons.index', ['status' => 'active']) }}"
           class="bg-white border {{ $status === 'active' ? 'border-emerald-500 ring-1 ring-emerald-500/20' : 'border-stone-200/90 hover:border-emerald-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Live Now</div>
            <div class="mt-1.5 text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['active']) }}</div>
        </a>

        <a href="{{ route('admin.coupons.index', ['status' => 'scheduled']) }}"
           class="bg-white border {{ $status === 'scheduled' ? 'border-[#C5A059] ring-1 ring-[#C5A059]/20' : 'border-stone-200/90 hover:border-[#C5A059]' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Scheduled</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#9A7838] tabular-nums">{{ number_format($stats['scheduled']) }}</div>
        </a>

        <a href="{{ route('admin.coupons.index', ['status' => 'expired']) }}"
           class="bg-white border {{ $status === 'expired' ? 'border-rose-400 ring-1 ring-rose-400/20' : 'border-stone-200/90 hover:border-rose-300' }} rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Expired</div>
            <div class="mt-1.5 text-xl font-display font-bold text-rose-600 tabular-nums">{{ number_format($stats['expired']) }}</div>
        </a>

        <div class="col-span-2 lg:col-span-1 bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Redemptions</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['redemptions']) }}</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.coupons.index') }}"
          class="bg-white border border-stone-200/90 rounded-xl p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-4 relative">
                <i class="fas fa-search text-xs text-stone-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search coupon code or description..."
                       class="w-full h-9 pl-9 pr-3 rounded-lg border border-stone-200 text-xs text-[#111315] placeholder:text-stone-400 focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
            </div>

            <div class="lg:col-span-3">
                <select name="status"
                        onchange="this.form.submit()"
                        class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                    <option value="">All Statuses</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Live Now</option>
                    <option value="scheduled" {{ $status === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Paused / Inactive</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="type"
                        onchange="this.form.submit()"
                        class="w-full h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                    <option value="">All Types</option>
                    <option value="percentage" {{ $type === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                    <option value="fixed" {{ $type === 'fixed' ? 'selected' : '' }}>Fixed (RWF)</option>
                    <option value="free_shipping" {{ $type === 'free_shipping' ? 'selected' : '' }}>Free Shipping</option>
                </select>
            </div>

            <div class="lg:col-span-3 flex items-center gap-2">
                <select name="sort"
                        onchange="this.form.submit()"
                        class="flex-1 h-9 px-3 rounded-lg border border-stone-200 bg-white text-xs text-[#111315] focus:border-[#C5A059] outline-none">
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Newest First</option>
                    <option value="code_asc" {{ $sort === 'code_asc' ? 'selected' : '' }}>Code A → Z</option>
                    <option value="most_used" {{ $sort === 'most_used' ? 'selected' : '' }}>Most Redeemed</option>
                    <option value="expiring_soon" {{ $sort === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                </select>

                <button type="submit"
                        class="h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors shrink-0">
                    Filter
                </button>

                @if($search !== '' || $status !== '' || $type !== '' || $sort !== 'latest')
                    <a href="{{ route('admin.coupons.index') }}"
                       class="h-9 px-2.5 inline-flex items-center justify-center rounded-lg border border-stone-200 hover:bg-stone-50 text-xs text-stone-600 shrink-0"
                       title="Reset filters">
                        <i class="fas fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Bulk Action Bar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         x-transition
         class="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#111315] text-white px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-md bg-[#C5A059] text-[#111315] font-bold tabular-nums"
                  x-text="selectedIds.length"></span>
            <span>coupon(s) selected</span>
            <button type="button" @click="clearSelection()" class="text-stone-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form method="POST" action="{{ route('admin.coupons.bulk') }}" class="flex flex-wrap items-center gap-2">
            @csrf
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>

            <button type="submit" name="action" value="activate"
                    class="h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition-colors">
                Activate
            </button>
            <button type="submit" name="action" value="deactivate"
                    class="h-8 px-3 rounded-lg bg-stone-700 hover:bg-stone-600 text-white text-xs font-medium transition-colors">
                Pause
            </button>
            <button type="submit" name="action" value="delete"
                    onclick="return confirm('Delete all selected coupons permanently?');"
                    class="h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium transition-colors">
                Delete
            </button>
        </form>
    </div>

    {{-- Coupons Grid --}}
    @if($coupons->isNotEmpty())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($coupons as $coupon)
                @php
                    $usedCount = max((int) ($coupon->usages_count ?? 0), (int) ($coupon->times_used ?? 0));
                    $now = now();
                    $isExpired = $coupon->expires_at && $coupon->expires_at->lt($now);
                    $isScheduled = $coupon->is_active && $coupon->starts_at && $coupon->starts_at->gt($now);
                    $isExhausted = $coupon->usage_limit && $usedCount >= $coupon->usage_limit;

                    if (!$coupon->is_active) {
                        $statusLabel = 'Paused';
                        $statusClass = 'bg-stone-100 text-stone-600 border-stone-200';
                    } elseif ($isExpired) {
                        $statusLabel = 'Expired';
                        $statusClass = 'bg-rose-50 text-rose-700 border-rose-200';
                    } elseif ($isExhausted) {
                        $statusLabel = 'Limit Reached';
                        $statusClass = 'bg-amber-50 text-amber-800 border-amber-200';
                    } elseif ($isScheduled) {
                        $statusLabel = 'Scheduled';
                        $statusClass = 'bg-[#C5A059]/15 text-[#8A682B] border-[#C5A059]/40';
                    } else {
                        $statusLabel = 'Live';
                        $statusClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    }
                @endphp

                <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden hover:border-stone-300 transition-colors flex flex-col justify-between"
                     :class="selectedIds.includes({{ $coupon->id }}) ? 'ring-2 ring-[#C5A059]/50 border-[#C5A059]' : ''">
                    <div class="p-5 space-y-4">
                        {{-- Top row --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <input type="checkbox"
                                       value="{{ $coupon->id }}"
                                       :checked="selectedIds.includes({{ $coupon->id }})"
                                       @change="toggleOne({{ $coupon->id }})"
                                       class="mt-1 rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-lg bg-[#0F1115] text-[#C5A059] font-mono text-sm font-bold tracking-wider uppercase">
                                            {{ $coupon->code }}
                                        </span>
                                        <button type="button"
                                                onclick="window.copyCouponCode(@js($coupon->code), this)"
                                                title="Copy coupon code"
                                                class="w-7 h-7 rounded-md border border-stone-200 hover:bg-stone-50 text-stone-500 text-[11px] inline-flex items-center justify-center">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                        <span class="px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $statusClass }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </div>

                                    {{-- Discount Magnitude --}}
                                    <div class="mt-3 flex items-baseline gap-2">
                                        @if($coupon->type === 'percentage')
                                            <span class="text-2xl font-display font-bold text-[#111315] tabular-nums">{{ rtrim(rtrim(number_format((float) $coupon->value, 2), '0'), '.') }}% OFF</span>
                                            @if($coupon->max_discount)
                                                <span class="text-[11px] text-stone-500">cap {{ number_format($coupon->max_discount, 0) }} RWF</span>
                                            @endif
                                        @elseif($coupon->type === 'fixed')
                                            <span class="text-2xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($coupon->value, 0) }} <span class="text-xs font-semibold text-stone-500">RWF OFF</span></span>
                                        @else
                                            <span class="text-xl font-display font-bold text-[#9A7838]">Free Shipping Voucher</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Quick Actions --}}
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            title="{{ $coupon->is_active ? 'Pause coupon' : 'Activate coupon' }}"
                                            class="h-8 px-2.5 inline-flex items-center gap-1 rounded-lg border text-[11px] font-medium transition-colors {{ $coupon->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-stone-200 bg-stone-50 text-stone-600 hover:bg-stone-100' }}">
                                        <i class="fas {{ $coupon->is_active ? 'fa-pause' : 'fa-play' }} text-[10px]"></i>
                                        <span>{{ $coupon->is_active ? 'Pause' : 'Enable' }}</span>
                                    </button>
                                </form>

                                <a href="{{ route('admin.coupons.edit', $coupon) }}"
                                   class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-stone-200 text-stone-600 hover:bg-stone-100 text-xs transition-colors"
                                   title="Edit coupon">
                                    <i class="fas fa-pen text-[11px]"></i>
                                </a>

                                <button type="button"
                                        @click="deleteModal = { open: true, code: @js($coupon->code), action: @js(route('admin.coupons.destroy', $coupon)) }"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs transition-colors"
                                        title="Delete coupon">
                                    <i class="fas fa-trash text-[11px]"></i>
                                </button>
                            </div>
                        </div>

                        @if($coupon->description)
                            <p class="text-xs text-stone-500 line-clamp-2">{{ $coupon->description }}</p>
                        @endif

                        {{-- Rules Summary Grid --}}
                        <div class="grid grid-cols-3 gap-3 pt-3 border-t border-stone-100 text-xs">
                            <div>
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Min Order</div>
                                <div class="mt-0.5 font-semibold text-[#111315] tabular-nums">
                                    {{ $coupon->min_order_amount ? number_format($coupon->min_order_amount, 0) . ' RWF' : 'None' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Per User</div>
                                <div class="mt-0.5 font-semibold text-[#111315] tabular-nums">
                                    Max {{ $coupon->usage_limit_per_user ?? 1 }}×
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Schedule</div>
                                <div class="mt-0.5 font-medium text-stone-700 truncate tabular-nums">
                                    @if($coupon->expires_at)
                                        Ends {{ $coupon->expires_at->format('M d, Y') }}
                                    @elseif($coupon->starts_at)
                                        Starts {{ $coupon->starts_at->format('M d, Y') }}
                                    @else
                                        No expiry
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Budget Bar --}}
                        @if($coupon->usage_limit)
                            @php
                                $pct = min(100, round(($usedCount / $coupon->usage_limit) * 100));
                                $barClass = $pct >= 90 ? 'bg-rose-500' : ($pct >= 70 ? 'bg-amber-500' : 'bg-[#C5A059]');
                            @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[11px] tabular-nums">
                                    <span class="text-stone-500">Budget Utilization</span>
                                    <span class="font-semibold text-[#111315]">{{ number_format($usedCount) }} / {{ number_format($coupon->usage_limit) }} ({{ $pct }}%)</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center justify-between text-[11px] text-stone-500 pt-1">
                                <span>Redemptions recorded</span>
                                <span class="font-semibold text-[#111315] tabular-nums">{{ number_format($usedCount) }} used (unlimited cap)</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($coupons->hasPages())
            <div class="bg-white border border-stone-200/90 rounded-xl px-4 py-3">
                {{ $coupons->links() }}
            </div>
        @endif
    @else
        <div class="bg-white border border-stone-200/90 rounded-xl py-14 px-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-stone-100 text-stone-400 flex items-center justify-center mx-auto">
                <i class="fas fa-ticket-alt text-lg"></i>
            </div>
            <h2 class="text-sm font-display font-bold text-[#111315]">No coupons match your criteria</h2>
            <p class="text-xs text-stone-500">Create a promotional voucher code or clear active filters.</p>
            <div>
                <a href="{{ route('admin.coupons.create') }}"
                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#111315] text-white text-xs font-medium">
                    <i class="fas fa-plus text-[11px] text-[#C5A059]"></i>
                    <span>Create Coupon</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Delete Modal --}}
    <div x-show="deleteModal.open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="deleteModal.open = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                        <i class="fas fa-triangle-exclamation text-sm"></i>
                    </div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Delete Coupon</h3>
                </div>
                <button type="button" @click="deleteModal.open = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="p-5 text-xs text-stone-600">
                Permanently delete coupon <strong class="font-mono text-[#111315]" x-text="deleteModal.code"></strong>?
                Existing order discounts are preserved, but this code can no longer be redeemed.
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
                        Delete Coupon
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function couponsIndex(pageIds) {
    return {
        pageIds: pageIds || [],
        selectedIds: [],
        deleteModal: { open: false, code: '', action: '' },
        toggleOne(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        },
        clearSelection() {
            this.selectedIds = [];
        },
    };
}

window.copyCouponCode = async (code, btn) => {
    try {
        await navigator.clipboard.writeText(code);
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-emerald-600"></i>';
        setTimeout(() => { btn.innerHTML = orig; }, 1400);
    } catch (_) {}
};
</script>
@endpush
