@extends('layouts.dashboard')

@section('title', 'Edit Coupon — ' . $coupon->code)

@section('content')
<div x-data="{ showDelete: false }" @keydown.window.escape="showDelete = false" class="max-w-5xl mx-auto space-y-6 pb-8">

    {{-- Top Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <a href="{{ route('admin.coupons.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-[#111315] transition-colors mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>Back to Coupons</span>
            </a>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight font-mono">{{ $coupon->code }}</h1>
                <span class="px-2 py-0.5 rounded bg-stone-100 text-stone-600 font-mono text-[11px]">#{{ $coupon->id }}</span>
            </div>
        </div>

        <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST">
            @csrf
            <button type="submit"
                    class="h-9 px-3.5 inline-flex items-center gap-1.5 rounded-lg border text-xs font-medium transition-colors {{ $coupon->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                <i class="fas {{ $coupon->is_active ? 'fa-pause' : 'fa-play' }} text-[10px]"></i>
                <span>{{ $coupon->is_active ? 'Pause Coupon' : 'Activate Coupon' }}</span>
            </button>
        </form>
    </div>

    {{-- Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <div class="font-semibold mb-1">Please fix the following errors:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8">
            @include('admin.coupons._form', ['coupon' => $coupon])
        </div>

        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Coupon Snapshot</h2>
                @php
                    $usedCount = max((int) ($coupon->usages_count ?? 0), (int) ($coupon->times_used ?? 0));
                @endphp
                <dl class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Total Used</dt>
                        <dd class="font-semibold text-[#111315] tabular-nums">
                            {{ number_format($usedCount) }}
                            @if($coupon->usage_limit) / {{ number_format($coupon->usage_limit) }} @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Strategy</dt>
                        <dd class="font-medium text-[#111315] capitalize">{{ str_replace('_', ' ', $coupon->type) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-stone-500">Created</dt>
                        <dd class="text-stone-700 tabular-nums">{{ $coupon->created_at?->format('M d, Y') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Recent Redemptions</h2>
                @if(isset($recentUsages) && $recentUsages->isNotEmpty())
                    <div class="divide-y divide-stone-100 text-xs">
                        @foreach($recentUsages as $usage)
                            <div class="py-2 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-medium text-[#111315] truncate">{{ $usage->user?->name ?? 'Customer' }}</div>
                                    <div class="text-[10px] text-stone-400 truncate">{{ $usage->created_at?->diffForHumans() }}</div>
                                </div>
                                <span class="font-mono font-semibold text-emerald-700 text-[11px] shrink-0">
                                    -{{ number_format($usage->discount_amount ?? 0, 0) }} RWF
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-stone-400">No redemptions logged yet.</p>
                @endif
            </div>

            <div class="bg-white border border-rose-200/80 rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-rose-700">Danger Zone</h2>
                <p class="text-[11px] text-stone-600">Deleting removes this promo code permanently.</p>
                <button type="button"
                        @click="showDelete = true"
                        class="w-full h-9 inline-flex items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors">
                    <i class="fas fa-trash text-[11px]"></i>
                    <span>Delete Coupon</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="showDelete"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F1115]/60 backdrop-blur-[1px]"
         @click.self="showDelete = false">
        <div class="w-full max-w-md bg-white border border-stone-200 rounded-2xl shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h3 class="text-sm font-display font-bold text-[#111315]">Delete Coupon {{ $coupon->code }}</h3>
                <button type="button" @click="showDelete = false" class="text-stone-400 hover:text-stone-600">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <div class="p-5 text-xs text-stone-600">Are you sure? This action cannot be undone.</div>
            <div class="px-5 py-3.5 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2">
                <button type="button" @click="showDelete = false"
                        class="h-8 px-3 rounded-lg border border-stone-200 bg-white text-xs font-medium text-stone-700">
                    Cancel
                </button>
                <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST">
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
