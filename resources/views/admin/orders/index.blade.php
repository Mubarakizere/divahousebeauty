@extends('layouts.dashboard')

@section('title', 'Orders')

@section('content')
<div x-data="ordersIndex({{ $orders->pluck('id')->toJson() }})"
     @keydown.window.escape="closeConfirm()"
     class="space-y-6 pb-8">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] tracking-tight">Orders Management</h1>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700 tabular-nums">
                    {{ number_format($orders->total()) }} matching
                </span>
            </div>
            <p class="text-xs text-stone-500 mt-0.5">Track fulfillment, verify payments, quote DHL shipping, and export records.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.orders.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <i class="fas fa-download text-[11px] text-stone-400"></i>
                <span>Export Filtered CSV</span>
            </a>
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-chart-line text-[11px] text-[#C5A059]"></i>
                <span>Analytics</span>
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

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Orders</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['total_orders']) }}</span>
                <span class="text-[11px] text-amber-700 font-medium tabular-nums">{{ $stats['open_count'] }} open</span>
            </div>
        </div>

        <div class="bg-white border border-stone-200/90 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Paid Revenue</div>
            <div class="mt-1.5 flex items-baseline gap-1">
                <span class="text-xl font-display font-bold text-emerald-700 tabular-nums">{{ number_format($stats['paid_revenue'], 0) }}</span>
                <span class="text-[10px] font-semibold text-stone-400">RWF</span>
            </div>
            <div class="text-[10px] text-stone-400 mt-0.5 tabular-nums">of {{ number_format($stats['total_revenue'], 0) }} RWF active</div>
        </div>

        <a href="{{ route('admin.orders.index', ['payment' => 'unpaid']) }}" class="bg-white border border-stone-200/90 hover:border-rose-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Unpaid Active</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-rose-600 tabular-nums">{{ number_format($stats['unpaid_count']) }}</span>
                <span class="text-[11px] text-stone-400">orders →</span>
            </div>
        </a>

        <a href="{{ route('admin.orders.index', ['payment' => 'paid', 'shipping' => 'needs_quote']) }}" class="bg-white border border-stone-200/90 hover:border-amber-300 rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Needs DHL Quote</div>
            <div class="mt-1.5 flex items-baseline gap-2">
                <span class="text-xl font-display font-bold text-amber-600 tabular-nums">{{ number_format($stats['shipping_quote_needed']) }}</span>
                <span class="text-[11px] text-stone-400">paid orders →</span>
            </div>
        </a>

        <a href="{{ route('admin.orders.index', ['shipping' => 'awaiting_payment']) }}" class="col-span-2 lg:col-span-1 bg-white border border-stone-200/90 hover:border-[#C5A059] rounded-xl p-4 transition-colors">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Shipping Collected</div>
            <div class="mt-1.5 flex items-baseline gap-1">
                <span class="text-xl font-display font-bold text-[#111315] tabular-nums">{{ number_format($stats['shipping_collected'], 0) }}</span>
                <span class="text-[10px] font-semibold text-stone-400">RWF</span>
            </div>
            <div class="text-[10px] text-amber-700 mt-0.5 tabular-nums">{{ $stats['shipping_unpaid'] }} awaiting customer pay</div>
        </a>
    </div>

    {{-- Status Tabs & Filter Controls --}}
    <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
        {{-- Tabs --}}
        @php
            $tabs = [
                'all' => 'All Orders',
                'pending' => 'Pending / Unpaid',
                'confirmed' => 'Confirmed / Paid',
                'processing' => 'Processing',
                'shipped' => 'Shipped / Transit',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ];
            $currentTab = $filters['status'] !== '' ? '' : ($filters['tab'] ?: 'all');
        @endphp
        <div class="border-b border-stone-100 px-4 pt-2 flex items-center gap-1 overflow-x-auto no-scrollbar">
            @foreach($tabs as $tabKey => $tabLabel)
                @php
                    $isActiveTab = $currentTab === $tabKey;
                    $tabUrl = route('admin.orders.index', array_merge(request()->except(['status', 'page']), ['tab' => $tabKey]));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex items-center gap-2 px-3 py-2.5 text-xs font-medium border-b-2 whitespace-nowrap transition-colors
                          {{ $isActiveTab
                                ? 'border-[#C5A059] text-[#111315] font-semibold'
                                : 'border-transparent text-stone-500 hover:text-[#111315]' }}">
                    <span>{{ $tabLabel }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $isActiveTab ? 'bg-[#111315] text-white' : 'bg-stone-100 text-stone-600' }}">
                        {{ $tabCounts[$tabKey] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Filters Form --}}
        <form method="GET" action="{{ route('admin.orders.index') }}" class="p-4 space-y-3" x-data="{ showAdvanced: {{ ($filters['date_from'] || $filters['date_to'] || $filters['status']) ? 'true' : 'false' }} }">
            <input type="hidden" name="tab" value="{{ $filters['tab'] }}">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                {{-- Search --}}
                <div class="md:col-span-5">
                    <div class="relative">
                        <i class="fas fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 text-xs"></i>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search #ORD, name, phone, email, address, transaction..."
                               class="w-full h-9 pl-9 pr-3 text-xs border border-stone-200 rounded-lg bg-stone-50/60 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                    </div>
                </div>

                {{-- Payment --}}
                <div class="md:col-span-2">
                    <select name="payment" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Payment: All</option>
                        <option value="paid" @selected($filters['payment'] === 'paid')>Paid Only</option>
                        <option value="unpaid" @selected($filters['payment'] === 'unpaid')>Unpaid Only</option>
                    </select>
                </div>

                {{-- Shipping --}}
                <div class="md:col-span-2">
                    <select name="shipping" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Shipping: All</option>
                        <option value="needs_quote" @selected($filters['shipping'] === 'needs_quote')>Needs DHL Quote</option>
                        <option value="awaiting_payment" @selected($filters['shipping'] === 'awaiting_payment')>Awaiting Ship Pay</option>
                        <option value="paid" @selected($filters['shipping'] === 'paid')>Shipping Paid</option>
                    </select>
                </div>

                {{-- Actions --}}
                <div class="md:col-span-3 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                        Apply
                    </button>
                    <button type="button" @click="showAdvanced = !showAdvanced"
                            class="h-9 px-2.5 rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs transition-colors"
                            title="More filters">
                        <i class="fas fa-sliders"></i>
                    </button>
                    @if(collect($filters)->except(['tab', 'sort'])->filter()->isNotEmpty() || ($filters['tab'] && $filters['tab'] !== 'all') || $filters['sort'] !== 'latest')
                        <a href="{{ route('admin.orders.index') }}"
                           class="h-9 px-2.5 inline-flex items-center rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 text-xs transition-colors"
                           title="Reset all filters">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Advanced Filter Row --}}
            <div x-show="showAdvanced" x-cloak class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-3 border-t border-stone-100">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">Exact Status</label>
                    <select name="status" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="">Any (Use Tab)</option>
                        @foreach($statusOptions as $val => $label)
                            <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                           class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                           class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">Sort By</label>
                    <select name="sort" class="w-full h-9 px-2.5 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Newest First</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest First</option>
                        <option value="total_desc" @selected($filters['sort'] === 'total_desc')>Highest Total</option>
                        <option value="total_asc" @selected($filters['sort'] === 'total_asc')>Lowest Total</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    {{-- Bulk Action Toolbar --}}
    <div x-show="selectedIds.length > 0"
         x-cloak
         class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-[#111315] text-white rounded-xl px-4 py-3 shadow-lg">
        <div class="flex items-center gap-3 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#C5A059] text-[#111315] font-bold tabular-nums" x-text="selectedIds.length"></span>
            <span class="font-medium">order(s) selected</span>
            <button type="button" @click="selectedIds = []" class="text-zinc-400 hover:text-white underline text-[11px]">Clear</button>
        </div>

        <form action="{{ route('admin.orders.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2">
            @csrf
            <template x-for="id in selectedIds" :key="'bulk-' + id">
                <input type="hidden" name="order_ids[]" :value="id">
            </template>

            <select name="action" required class="h-8 px-2.5 rounded-lg bg-zinc-800 border border-zinc-700 text-xs text-white focus:outline-none focus:border-[#C5A059]">
                <option value="">Choose bulk action...</option>
                <option value="mark_paid">Mark as Paid</option>
                <option value="status:processing">Set Status: Processing</option>
                <option value="status:shipped">Set Status: Shipped</option>
                <option value="status:delivered">Set Status: Delivered</option>
                <option value="status:completed">Set Status: Completed</option>
                <option value="status:cancelled">Set Status: Cancelled</option>
                <option value="export">Export Selected CSV</option>
            </select>

            <button type="submit" class="h-8 px-3.5 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                Apply Action
            </button>
        </form>
    </div>

    {{-- Orders List --}}
    @if($orders->count())
        <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">

            {{-- Desktop Table --}}
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-stone-200 bg-stone-50/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <th class="py-3 pl-4 pr-2 w-10 text-center">
                                <input type="checkbox"
                                       @change="toggleAll($event.target.checked)"
                                       :checked="selectedIds.length > 0 && selectedIds.length === pageIds.length"
                                       class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                            </th>
                            <th class="py-3 px-3 text-left">Order</th>
                            <th class="py-3 px-3 text-left">Customer</th>
                            <th class="py-3 px-3 text-left">Items</th>
                            <th class="py-3 px-3 text-left">Status</th>
                            <th class="py-3 px-3 text-left">Payment &amp; DHL</th>
                            <th class="py-3 px-3 text-right">Total</th>
                            <th class="py-3 pl-3 pr-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($orders as $order)
                            @php
                                $displayId = $order->masked_order_id ?: ('#' . $order->id);
                                $statusMap = [
                                    'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'pending_payment' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'confirmed' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'processing' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'shipped' => 'bg-violet-50 text-violet-700 border-violet-200',
                                    'out_for_delivery' => 'bg-orange-50 text-orange-700 border-orange-200',
                                    'delivered' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'refunded' => 'bg-stone-100 text-stone-700 border-stone-200',
                                    'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
                                ];
                                $badgeCls = $statusMap[$order->status] ?? 'bg-stone-100 text-stone-700 border-stone-200';
                                $firstItem = $order->items->first();
                                $itemsQty = $order->items->sum('quantity');
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="py-3.5 pl-4 pr-2 text-center">
                                    <input type="checkbox"
                                           value="{{ $order->id }}"
                                           x-model.number="selectedIds"
                                           class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                                </td>

                                {{-- Order ID + Timestamp --}}
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order->id) }}"
                                       class="font-mono font-semibold text-[#111315] hover:text-[#A98643] transition-colors">
                                        {{ $displayId }}
                                    </a>
                                    <div class="text-[10px] text-stone-400 mt-0.5 tabular-nums">
                                        #{{ $order->id }} · {{ $order->created_at?->format('M j, Y H:i') ?? '—' }}
                                    </div>
                                </td>

                                {{-- Customer --}}
                                <td class="py-3.5 px-3">
                                    <div class="font-medium text-[#111315] truncate max-w-[190px]">
                                        {{ $order->customer_name ?? $order->user?->name ?? 'Guest Customer' }}
                                    </div>
                                    <div class="text-[11px] text-stone-500 truncate max-w-[190px]">
                                        {{ $order->customer_phone ?? $order->customer_email ?? $order->user?->email ?? '—' }}
                                    </div>
                                </td>

                                {{-- Items summary --}}
                                <td class="py-3.5 px-3">
                                    @if($firstItem)
                                        <div class="flex items-center gap-2">
                                            @if($firstItem->product)
                                                <img src="{{ $firstItem->product->first_image_url }}" alt="" class="w-8 h-8 rounded object-cover border border-stone-200 bg-stone-50 shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <div class="text-[#111315] font-medium truncate max-w-[170px]">
                                                    {{ $firstItem->product?->name ?? 'Deleted Product' }}
                                                </div>
                                                <div class="text-[10px] text-stone-400 tabular-nums">
                                                    {{ $itemsQty }} {{ Str::plural('unit', $itemsQty) }}
                                                    @if($order->items->count() > 1)
                                                        · +{{ $order->items->count() - 1 }} more
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-stone-400 italic">No items</span>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide border {{ $badgeCls }}">
                                        {{ str_replace('_', ' ', $order->status ?? 'pending') }}
                                    </span>
                                </td>

                                {{-- Payment & Shipping --}}
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        @if($order->is_paid)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                                <i class="fas fa-circle-check text-[10px]"></i> Paid
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                                <i class="fas fa-clock text-[10px]"></i> Unpaid
                                            </span>
                                        @endif
                                        @if($order->payment_method)
                                            <span class="text-[10px] px-1.5 py-0.2 rounded bg-stone-100 text-stone-600 uppercase">{{ $order->payment_method }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] mt-0.5 tabular-nums">
                                        @if($order->hasShippingCost())
                                            <span class="{{ $order->isShippingPaid() ? 'text-emerald-700' : 'text-amber-700 font-medium' }}">
                                                <i class="fas fa-truck mr-0.5"></i>
                                                {{ number_format($order->shipping_total, 0) }} RWF ({{ $order->isShippingPaid() ? 'Paid' : 'Due' }})
                                            </span>
                                        @else
                                            <span class="text-stone-400">DHL quote not set</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Total --}}
                                <td class="py-3.5 px-3 text-right whitespace-nowrap">
                                    <div class="font-bold text-[#111315] tabular-nums">
                                        {{ number_format($order->total, 0) }} <span class="text-[10px] font-normal text-stone-400">RWF</span>
                                    </div>
                                    @if($order->hasShippingCost())
                                        <div class="text-[10px] text-stone-400 tabular-nums">
                                            Grand: {{ number_format($order->grand_total, 0) }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="py-3.5 pl-3 pr-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        @if(!$order->is_paid)
                                            <form action="{{ route('admin.orders.markPaid', $order->id) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Mark {{ $displayId }} as paid?');">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit"
                                                        class="p-1.5 rounded-lg text-emerald-700 hover:bg-emerald-50 transition-colors"
                                                        title="Quick Mark Paid">
                                                    <i class="fas fa-check-double text-xs"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('admin.orders.invoice', $order->id) }}"
                                           target="_blank"
                                           class="p-1.5 rounded-lg text-stone-500 hover:text-[#111315] hover:bg-stone-100 transition-colors"
                                           title="Print Invoice">
                                            <i class="fas fa-print text-xs"></i>
                                        </a>

                                        <a href="{{ route('admin.orders.show', $order->id) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-stone-100 hover:bg-[#111315] text-[#111315] hover:text-white text-[11px] font-medium transition-colors"
                                           title="Manage Order">
                                            <span>Manage</span>
                                            <i class="fas fa-arrow-right text-[9px]"></i>
                                        </a>

                                        <button type="button"
                                                @click="openConfirm('{{ route('admin.orders.destroy', $order->id) }}', '{{ $displayId }}')"
                                                class="p-1.5 rounded-lg text-stone-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Delete Order">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="lg:hidden divide-y divide-stone-100">
                @foreach($orders as $order)
                    @php
                        $displayId = $order->masked_order_id ?: ('#' . $order->id);
                    @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <input type="checkbox" value="{{ $order->id }}" x-model.number="selectedIds"
                                       class="mt-1 rounded border-stone-300 text-[#111315]">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="font-mono text-sm font-bold text-[#111315]">
                                        {{ $displayId }}
                                    </a>
                                    <div class="text-xs text-stone-600 truncate">{{ $order->customer_name ?? $order->user?->name ?? 'Guest' }}</div>
                                    <div class="text-[11px] text-stone-400">{{ $order->created_at?->format('M j, Y H:i') ?? '—' }}</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-bold text-[#111315] tabular-nums">{{ number_format($order->total, 0) }} RWF</div>
                                <span class="text-[10px] font-semibold uppercase {{ $order->is_paid ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $order->is_paid ? 'Paid' : 'Unpaid' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase bg-stone-100 text-stone-700">
                                {{ str_replace('_', ' ', $order->status) }}
                            </span>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="px-2.5 py-1 rounded-lg border border-stone-200 text-xs text-stone-600">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="px-3 py-1 rounded-lg bg-[#111315] text-white text-xs font-medium">
                                    Manage
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pagination --}}
        @if($orders->hasPages())
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-stone-200/90 rounded-xl px-4 py-3 text-xs">
                <div class="text-stone-500 tabular-nums">
                    Showing <strong class="text-[#111315]">{{ $orders->firstItem() }}</strong>–<strong class="text-[#111315]">{{ $orders->lastItem() }}</strong> of <strong class="text-[#111315]">{{ $orders->total() }}</strong> orders
                </div>
                <div>
                    {{ $orders->links() }}
                </div>
            </div>
        @endif

    @else
        <div class="bg-white border border-stone-200/90 rounded-xl p-12 text-center">
            <div class="w-14 h-14 bg-stone-100 rounded-full flex items-center justify-center mx-auto mb-3 text-stone-400">
                <i class="fas fa-bag-shopping text-xl"></i>
            </div>
            <h3 class="text-sm font-display font-semibold text-[#111315]">No orders match your filters</h3>
            <p class="text-xs text-stone-500 mt-1 mb-4">Try clearing your search query or switching status tabs.</p>
            <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#111315] text-white text-xs font-medium">
                Reset Filters
            </a>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    <div x-show="confirmOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4"
         @click.self="closeConfirm()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h2 class="text-sm font-display font-bold text-[#111315]">Delete Order</h2>
                    <p class="text-xs text-stone-500">Permanent action</p>
                </div>
            </div>
            <p class="text-xs text-stone-600 leading-relaxed">
                Are you sure you want to delete order <strong class="text-[#111315] font-mono" x-text="displayId"></strong>? This will permanently remove the order, its items, and its status timeline.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="closeConfirm()" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                    Cancel
                </button>
                <form :action="deleteUrl" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                        Delete Order
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function ordersIndex(pageIds) {
        return {
            pageIds: pageIds || [],
            selectedIds: [],
            confirmOpen: false,
            deleteUrl: null,
            displayId: null,

            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageIds] : [];
            },
            openConfirm(url, idLabel) {
                this.deleteUrl = url;
                this.displayId = idLabel;
                this.confirmOpen = true;
            },
            closeConfirm() {
                this.confirmOpen = false;
            }
        };
    }
</script>
@endsection
