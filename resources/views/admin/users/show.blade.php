@extends('layouts.dashboard')

@section('title', 'User Profile — ' . $user->name)

@section('content')
@php
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn($p) => strtoupper(substr($p, 0, 1)))->implode('');
@endphp

<div class="space-y-6 pb-8" x-data="{ deleteModalOpen: false }">

    {{-- Top Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 text-stone-500 hover:text-[#111315] hover:bg-stone-50 shrink-0">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            @if($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-11 h-11 rounded-full object-cover border border-stone-200 shrink-0">
            @else
                <div class="w-11 h-11 rounded-full bg-[#111315] text-[#E5C687] flex items-center justify-center text-sm font-bold shrink-0">
                    {{ $initials ?: 'U' }}
                </div>
            @endif
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-display font-bold text-[#111315] truncate">{{ $user->name }}</h1>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase border
                        {{ $user->role === 'admin' ? 'bg-[#111315] text-[#E5C687] border-zinc-800' : 'bg-stone-100 text-stone-700 border-stone-200' }}">
                        {{ $user->role }}
                    </span>
                    @if($user->google_id)
                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-medium">Google OAuth</span>
                    @endif
                </div>
                <p class="text-xs text-stone-500 truncate mt-0.5">
                    {{ $user->email }} · Member since {{ $user->created_at?->format('M j, Y') ?? '—' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="mailto:{{ $user->email }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700">
                <i class="fas fa-envelope text-[11px] text-stone-400"></i> Email
            </a>
            <a href="{{ route('admin.users.edit', $user) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium">
                <i class="fas fa-pen text-[11px] text-[#C5A059]"></i> Edit User
            </a>
            @if(auth()->id() !== $user->id)
                <button type="button" @click="deleteModalOpen = true"
                        class="h-9 px-3 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition-colors">
                    Delete
                </button>
            @endif
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Lifetime Spend</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">
                {{ number_format($lifetimeSpend, 0) }} <span class="text-[10px] font-normal text-stone-400">RWF</span>
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Orders</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ $user->orders_count }}</div>
            <div class="text-[10px] text-emerald-700 mt-0.5 tabular-nums">{{ $paidOrdersCount }} paid</div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Avg Order Value</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">
                {{ number_format($avgOrderValue, 0) }} <span class="text-[10px] font-normal text-stone-400">RWF</span>
            </div>
        </div>
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Reviews Written</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ $user->reviews_count }}</div>
        </div>
        <div class="col-span-2 lg:col-span-1 bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Wishlist Items</div>
            <div class="mt-1.5 text-xl font-display font-bold text-[#111315] tabular-nums">{{ $user->wishlists_count }}</div>
        </div>
    </div>

    {{-- Orders + Addresses & Reviews --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Orders History --}}
        <div class="xl:col-span-8 bg-white border border-stone-200/90 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Order History</h2>
                <span class="text-xs text-stone-400 tabular-nums">Latest {{ $orders->count() }}</span>
            </div>

            @if($orders->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-stone-100 bg-stone-50/70 text-[10px] font-semibold uppercase tracking-wider text-stone-400">
                                <th class="text-left py-2.5 px-4">Order</th>
                                <th class="text-left py-2.5 px-4">Items</th>
                                <th class="text-left py-2.5 px-4">Status</th>
                                <th class="text-left py-2.5 px-4">Payment</th>
                                <th class="text-right py-2.5 px-4">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($orders as $order)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <a href="{{ route('admin.orders.show', $order->id) }}" class="font-mono font-semibold text-[#111315] hover:text-[#A98643]">
                                            {{ $order->masked_order_id ?: ('#' . $order->id) }}
                                        </a>
                                        <div class="text-[10px] text-stone-400">{{ $order->created_at?->format('M j, Y') }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-stone-600 tabular-nums">{{ $order->items->sum('quantity') }} items</td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-stone-100 text-stone-700">
                                            {{ str_replace('_', ' ', $order->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-[11px] font-semibold {{ $order->is_paid ? 'text-emerald-700' : 'text-rose-600' }}">
                                            {{ $order->is_paid ? 'Paid' : 'Unpaid' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-semibold text-[#111315] tabular-nums">
                                        {{ number_format($order->total, 0) }} RWF
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-10 text-center text-xs text-stone-400">This account has not placed any orders yet.</div>
            @endif
        </div>

        {{-- Right: Addresses & Reviews --}}
        <div class="xl:col-span-4 space-y-6">
            {{-- Saved Addresses --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5">
                <h2 class="text-sm font-display font-semibold text-[#111315] mb-3">Saved Addresses</h2>
                @if($addresses->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach($addresses as $addr)
                            <div class="text-xs bg-stone-50 border border-stone-200/70 rounded-lg p-3">
                                <div class="flex items-center justify-between font-semibold text-[#111315] mb-1">
                                    <span>{{ $addr->name }}</span>
                                    @if($addr->is_default)
                                        <span class="text-[9px] uppercase px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800">Default</span>
                                    @endif
                                </div>
                                <div class="text-stone-600">{{ $addr->address_line_1 }}{{ $addr->address_line_2 ? ', ' . $addr->address_line_2 : '' }}</div>
                                <div class="text-stone-500">{{ $addr->city }}{{ $addr->state ? ', ' . $addr->state : '' }} · {{ $addr->country }}</div>
                                @if($addr->phone)
                                    <div class="text-stone-400 font-mono text-[11px] mt-1">{{ $addr->phone }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-stone-400 italic">No saved addresses on file.</p>
                @endif
            </div>

            {{-- Reviews by User --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Recent Reviews</h2>
                    <a href="{{ route('admin.reviews.index', ['search' => $user->email]) }}" class="text-[11px] font-medium text-[#A98643] hover:underline">Manage →</a>
                </div>
                @if($reviews->isNotEmpty())
                    <div class="divide-y divide-stone-100">
                        @foreach($reviews as $rev)
                            <div class="py-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-[#111315] truncate">{{ $rev->product?->name ?? 'Product' }}</span>
                                    <span class="text-[#C5A059] font-semibold">{{ $rev->rating }}★</span>
                                </div>
                                @if($rev->review)
                                    <p class="text-stone-600 mt-1 line-clamp-2">{{ $rev->review }}</p>
                                @endif
                                <span class="inline-block mt-1 text-[10px] uppercase text-stone-400">{{ $rev->status }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-stone-400 italic">No reviews submitted yet.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Delete Modal --}}
    @if(auth()->id() !== $user->id)
        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4" @click.self="deleteModalOpen = false">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
                <h3 class="text-sm font-display font-bold text-[#111315]">Delete {{ $user->name }}?</h3>
                <p class="text-xs text-stone-600 mt-2">This permanently deletes the user account and cannot be undone.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700">Cancel</button>
                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Delete User</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
