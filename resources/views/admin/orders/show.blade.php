@extends('layouts.dashboard')

@section('title', 'Order ' . ($order->masked_order_id ?: ('#' . $order->id)))

@section('content')
@php
    $displayId = $order->masked_order_id ?: ('#' . $order->id);
    $itemsSubtotal = $order->subtotal > 0
        ? (float) $order->subtotal
        : (float) $order->items->sum(fn ($i) => (float) $i->price * (int) $i->quantity);
    $discountAmount = (float) ($order->discount ?? 0);
    $paymentsList = $order->relationLoaded('payments') ? $order->payments : collect();
    $histories = $order->relationLoaded('statusHistories') ? $order->statusHistories : collect();
    $savedAddresses = $order->user?->addresses ?? collect();
    $customerNote = $order->customer_notes ?: $order->notes;

    $statusBadgeMap = [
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
    $statusBadgeCls = $statusBadgeMap[$order->status] ?? 'bg-stone-100 text-stone-700 border-stone-200';

    // Fulfillment progress stepper mapping
    $steps = [
        ['key' => 'placed', 'label' => 'Order Placed', 'icon' => 'fa-receipt'],
        ['key' => 'confirmed', 'label' => 'Confirmed', 'icon' => 'fa-circle-check'],
        ['key' => 'processing', 'label' => 'Processing', 'icon' => 'fa-box-open'],
        ['key' => 'shipped', 'label' => 'Shipped', 'icon' => 'fa-truck-fast'],
        ['key' => 'delivered', 'label' => 'Delivered', 'icon' => 'fa-house-circle-check'],
    ];
    $stepIndex = match ($order->status) {
        'pending', 'pending_payment' => 0,
        'confirmed', 'paid' => 1,
        'processing' => 2,
        'shipped', 'out_for_delivery' => 3,
        'delivered', 'completed' => 4,
        default => -1,
    };
    $isTerminalNegative = in_array($order->status, ['cancelled', 'refunded', 'failed'], true);

    $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($order->customer_phone ?? ''));
@endphp

<div class="space-y-6 pb-10" x-data="{ copiedAddr: false, deleteModal: false }">

    {{-- Top Command Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white border border-stone-200/90 rounded-xl px-5 py-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.orders.index') }}"
                   class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-stone-200 text-stone-500 hover:text-[#111315] hover:bg-stone-50 transition-colors"
                   title="Back to Orders">
                    <i class="fas fa-arrow-left text-xs"></i>
                </a>
                <h1 class="text-lg sm:text-xl font-display font-bold text-[#111315] font-mono tracking-tight">
                    {{ $displayId }}
                </h1>
                <span class="text-xs font-mono text-stone-400">#{{ $order->id }}</span>
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold uppercase tracking-wide border {{ $statusBadgeCls }}">
                    {{ str_replace('_', ' ', $order->status ?? 'pending') }}
                </span>
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold border {{ $order->is_paid ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                    {{ $order->is_paid ? 'Order Paid' : 'Order Unpaid' }}
                </span>
                @if($order->hasShippingCost())
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold border {{ $order->isShippingPaid() ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                        DHL: {{ $order->isShippingPaid() ? 'Paid' : 'Awaiting Pay' }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-stone-500 pl-10">
                Placed {{ $order->created_at?->format('M j, Y \a\t H:i') ?? '—' }}
                @if($order->created_at)
                    ({{ $order->created_at->diffForHumans() }})
                @endif
                @if($order->user)
                    · Account: <a href="{{ route('admin.users.edit', $order->user) }}" class="font-medium text-[#A98643] hover:underline">{{ $order->user->name }}</a>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 pl-10 lg:pl-0">
            @if(!empty($order->customer_email))
                <a href="mailto:{{ $order->customer_email }}"
                   class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                    <i class="fas fa-envelope text-[11px] text-stone-400"></i>
                    <span>Email</span>
                </a>
            @endif

            @if(!empty($cleanPhone))
                <a href="https://wa.me/{{ $cleanPhone }}" target="_blank"
                   class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-emerald-50 hover:border-emerald-200 text-xs font-medium text-stone-700 hover:text-emerald-800 transition-colors">
                    <i class="fab fa-whatsapp text-sm text-emerald-600"></i>
                    <span>WhatsApp</span>
                </a>
            @endif

            <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-print text-[11px] text-[#C5A059]"></i>
                <span>Print Invoice</span>
            </a>
        </div>
    </div>

    {{-- Flash Alerts --}}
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
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Visual Fulfillment Stepper --}}
    <div class="bg-white border border-stone-200/90 rounded-xl p-5">
        @if($isTerminalNegative)
            <div class="flex items-center gap-3 text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-4 py-3 text-xs font-medium">
                <i class="fas fa-ban text-rose-600 text-sm"></i>
                <span>This order is currently marked as <strong class="uppercase">{{ str_replace('_', ' ', $order->status) }}</strong>.</span>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($steps as $idx => $step)
                    @php
                        $done = $idx <= $stepIndex;
                        $current = $idx === $stepIndex;
                    @endphp
                    <div class="relative flex items-center gap-3 p-3 rounded-lg border {{ $current ? 'border-[#C5A059] bg-[#FDFBF6]' : ($done ? 'border-emerald-200 bg-emerald-50/40' : 'border-stone-100 bg-stone-50/50') }}">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-xs
                                    {{ $current ? 'bg-[#111315] text-[#C5A059]' : ($done ? 'bg-emerald-600 text-white' : 'bg-stone-200 text-stone-500') }}">
                            <i class="fas {{ $step['icon'] }}"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[10px] uppercase tracking-wider {{ $done ? 'text-stone-500' : 'text-stone-400' }}">Step {{ $idx + 1 }}</div>
                            <div class="text-xs font-semibold truncate {{ $done ? 'text-[#111315]' : 'text-stone-400' }}">{{ $step['label'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Main 12-Column Workspace --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

        {{-- Left Column (8 cols): Items, Gateway Transactions, Timeline --}}
        <div class="xl:col-span-8 space-y-6">

            {{-- Order Items & Financial Breakdown --}}
            <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">
                        Order Items ({{ $order->items->sum('quantity') }})
                    </h2>
                    <span class="text-xs text-stone-400 tabular-nums">{{ $order->items->count() }} line(s)</span>
                </div>

                @if($order->items->count())
                    <div class="divide-y divide-stone-100">
                        @foreach($order->items as $item)
                            <div class="px-5 py-3.5 flex items-center gap-4 hover:bg-stone-50/60 transition-colors">
                                <div class="w-12 h-12 rounded-lg border border-stone-200 bg-stone-50 overflow-hidden shrink-0">
                                    @if($item->product)
                                        <img src="{{ $item->product->first_image_url }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-stone-300"><i class="fas fa-box-open"></i></div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    @if($item->product)
                                        <a href="{{ route('admin.products.edit', $item->product) }}" class="text-xs font-semibold text-[#111315] hover:text-[#A98643] truncate block">
                                            {{ $item->product->name }}
                                        </a>
                                    @else
                                        <div class="text-xs font-semibold text-stone-500">Product Removed (#{{ $item->product_id }})</div>
                                    @endif
                                    <div class="text-[11px] text-stone-400 mt-0.5 tabular-nums">
                                        Unit: {{ number_format($item->price, 0) }} RWF × {{ $item->quantity }}
                                        @if($item->product)
                                            · Stock now: <span class="{{ $item->product->stock <= 5 ? 'text-amber-600 font-medium' : '' }}">{{ $item->product->stock }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-xs font-bold text-[#111315] tabular-nums">
                                        {{ number_format($item->line_total, 0) }} RWF
                                    </div>
                                    <div class="text-[10px] text-stone-400">ID #{{ $item->product_id }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-10 text-center text-xs text-stone-400">No items linked to this order.</div>
                @endif

                {{-- Totals Footer --}}
                <div class="bg-stone-50/80 border-t border-stone-200/80 px-5 py-4 space-y-2 text-xs">
                    <div class="flex justify-between text-stone-600">
                        <span>Items Subtotal</span>
                        <span class="tabular-nums">{{ number_format($itemsSubtotal, 0) }} RWF</span>
                    </div>
                    @if($discountAmount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Coupon / Discount</span>
                            <span class="tabular-nums">-{{ number_format($discountAmount, 0) }} RWF</span>
                        </div>
                    @endif
                    <div class="flex justify-between font-semibold text-[#111315]">
                        <span>Order Product Total</span>
                        <span class="tabular-nums">{{ number_format($order->total, 0) }} RWF</span>
                    </div>
                    @if($order->hasShippingCost())
                        <div class="flex justify-between text-stone-600 pt-2 border-t border-stone-200/60">
                            <span>DHL Base Shipping</span>
                            <span class="tabular-nums">{{ number_format($order->shipping_cost, 0) }} RWF</span>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <span>Shipping Service Fee (5%)</span>
                            <span class="tabular-nums">{{ number_format($order->shipping_service_fee, 0) }} RWF</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center text-sm font-display font-bold text-[#111315] pt-2 border-t border-stone-200">
                        <span>Grand Total</span>
                        <span class="tabular-nums">{{ number_format($order->grand_total, 0) }} RWF</span>
                    </div>
                </div>
            </div>

            {{-- Customer Notes (if any) --}}
            @if(!empty($customerNote))
                <div class="bg-[#FDFBF6] border border-[#C5A059]/40 rounded-xl p-4 flex items-start gap-3">
                    <i class="fas fa-message text-[#A98643] mt-0.5 text-xs"></i>
                    <div>
                        <div class="text-xs font-semibold text-[#111315]">Customer Note</div>
                        <p class="text-xs text-stone-700 mt-0.5 leading-relaxed">{{ $customerNote }}</p>
                    </div>
                </div>
            @endif

            {{-- Payment Gateway Log --}}
            <div class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Payment &amp; Gateway Transactions</h2>
                    <span class="text-[11px] font-mono text-stone-400">Tx: {{ $order->transaction_id ?: ($order->payment_token ?: '—') }}</span>
                </div>

                @if($paymentsList->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-stone-100 bg-stone-50/70 text-[10px] font-semibold uppercase tracking-wider text-stone-400">
                                    <th class="text-left py-2.5 px-4">Type</th>
                                    <th class="text-left py-2.5 px-4">Reference / Token</th>
                                    <th class="text-left py-2.5 px-4">Method</th>
                                    <th class="text-left py-2.5 px-4">Status</th>
                                    <th class="text-right py-2.5 px-4">Amount</th>
                                    <th class="text-right py-2.5 px-4">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach($paymentsList as $pay)
                                    <tr>
                                        <td class="py-3 px-4 font-medium uppercase text-[11px]">{{ $pay->payment_type ?? 'order' }}</td>
                                        <td class="py-3 px-4 font-mono text-[11px] text-stone-600">
                                            <div>{{ $pay->payment_ref ?: 'Pending ref' }}</div>
                                            <div class="text-[10px] text-stone-400 truncate max-w-[160px]">{{ $pay->request_token }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-stone-600">{{ $pay->payment_method ?: 'Weflexfy' }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase
                                                {{ $pay->isSuccessful() ? 'bg-emerald-50 text-emerald-700' : ($pay->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                                {{ $pay->status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right font-semibold tabular-nums">{{ number_format($pay->amount, 0) }} {{ $pay->currency }}</td>
                                        <td class="py-3 px-4 text-right text-stone-400 tabular-nums">{{ $pay->created_at?->format('M j, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-6 text-xs text-stone-500 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-stone-400">Method:</span> <strong class="text-[#111315]">{{ $order->payment_method ?: 'Unspecified' }}</strong>
                            <span class="mx-2 text-stone-300">·</span>
                            <span class="text-stone-400">Paid at:</span> <strong class="text-[#111315]">{{ $order->paid_at?->format('M j, Y H:i') ?: '—' }}</strong>
                        </div>
                        <span class="text-[11px] text-stone-400">No gateway records logged yet.</span>
                    </div>
                @endif
            </div>

            {{-- Status & Activity Timeline + Add Note --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">Order Timeline &amp; Internal Notes</h2>
                    <span class="text-[11px] text-stone-400 tabular-nums">{{ $histories->count() }} event(s)</span>
                </div>

                {{-- Quick Add Internal Note --}}
                <form action="{{ route('admin.orders.addNote', $order->id) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text"
                           name="notes"
                           required
                           placeholder="Add internal note (e.g., Called customer to confirm Kigali drop-off)..."
                           class="flex-1 h-9 px-3 text-xs border border-stone-200 rounded-lg bg-stone-50/70 focus:bg-white focus:outline-none focus:border-[#C5A059]">
                    <button type="submit" class="h-9 px-4 rounded-lg bg-stone-100 hover:bg-[#111315] text-[#111315] hover:text-white text-xs font-medium transition-colors shrink-0">
                        <i class="fas fa-plus mr-1 text-[10px]"></i> Add Note
                    </button>
                </form>

                @if($histories->count() > 0)
                    <div class="space-y-4 pl-3 border-l border-stone-200">
                        @foreach($histories as $hist)
                            <div class="relative pl-4">
                                <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-[#C5A059] ring-4 ring-white"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="font-semibold text-[#111315]">
                                        @if($hist->status_from && $hist->status_from !== $hist->status_to)
                                            <span>{{ ucwords(str_replace('_', ' ', $hist->status_from)) }}</span>
                                            <i class="fas fa-arrow-right text-[10px] text-stone-400 mx-1"></i>
                                            <span class="text-[#A98643]">{{ ucwords(str_replace('_', ' ', $hist->status_to)) }}</span>
                                        @else
                                            <span>{{ ucwords(str_replace('_', ' ', $hist->status_to)) }}</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-stone-400 tabular-nums">
                                        {{ $hist->created_at?->format('M j, Y H:i') }}
                                        @if($hist->updatedBy)
                                            · {{ $hist->updatedBy->name }}
                                        @endif
                                    </span>
                                </div>
                                @if($hist->notes)
                                    <p class="text-xs text-stone-600 mt-1">{{ $hist->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-stone-400 italic">No status transitions or notes recorded yet.</p>
                @endif
            </div>

        </div>

        {{-- Right Column (4 cols): Status Update, Payment Action, DHL Shipping, Customer & Addresses, Danger Zone --}}
        <div class="xl:col-span-4 space-y-6">

            {{-- Update Order Status --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5">
                <h2 class="text-sm font-display font-semibold text-[#111315] mb-4">Update Fulfillment Status</h2>

                <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Status</label>
                        <select id="status" name="status" class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059]">
                            @foreach($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status_notes" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Timeline Note (Optional)</label>
                        <textarea id="status_notes" name="notes" rows="2" placeholder="Tracking number, dispatch note..."
                                  class="w-full px-3 py-2 text-xs border border-stone-200 rounded-lg bg-white focus:outline-none focus:border-[#C5A059] resize-none"></textarea>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-stone-600 cursor-pointer">
                        <input type="checkbox" name="notify_customer" value="1" class="rounded border-stone-300 text-[#111315] focus:ring-[#C5A059]">
                        <span>Email status notification to customer</span>
                    </label>

                    <button type="submit" class="w-full h-9 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                        Save Status Update
                    </button>
                </form>
            </div>

            {{-- Payment Action Card --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5">
                <h2 class="text-sm font-display font-semibold text-[#111315] mb-3">Order Payment</h2>

                @if(!$order->is_paid)
                    <form action="{{ route('admin.orders.markPaid', $order->id) }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PUT')

                        <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                            Order is currently <strong>Unpaid</strong>. Confirm payment to mark it paid and move pending orders to <em>Confirmed</em>.
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">Method</label>
                                <input type="text" name="payment_method" value="{{ old('payment_method', $order->payment_method ?: 'MoMo / Cash') }}"
                                       class="w-full h-8 px-2.5 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400 mb-1">Tx Reference</label>
                                <input type="text" name="transaction_id" value="{{ old('transaction_id', $order->transaction_id) }}" placeholder="Optional"
                                       class="w-full h-8 px-2.5 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059]">
                            </div>
                        </div>

                        <button type="submit" class="w-full h-9 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                            <i class="fas fa-check-circle mr-1.5"></i> Mark Order as Paid
                        </button>
                    </form>
                @else
                    <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900 space-y-1">
                        <div class="font-semibold flex items-center gap-1.5">
                            <i class="fas fa-circle-check text-emerald-600"></i>
                            Payment Confirmed
                        </div>
                        <div class="text-[11px] text-emerald-800/80">
                            Paid at: {{ $order->paid_at?->format('M j, Y H:i') ?? '—' }}
                        </div>
                        @if($order->transaction_id)
                            <div class="text-[11px] font-mono text-emerald-800/80 break-all">Ref: {{ $order->transaction_id }}</div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- DHL Shipping Cost Card (Live 5% Fee Preview) --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5"
                 x-data="{
                    baseCost: {{ json_encode((float) ($order->shipping_cost > 0 ? $order->shipping_cost : 0)) }},
                    get fee() { return Math.round((parseFloat(this.baseCost) || 0) * 0.05); },
                    get total() { return Math.round(parseFloat(this.baseCost) || 0) + this.fee; },
                    fmt(n) { return new Intl.NumberFormat('en-US').format(n); }
                 }">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-display font-semibold text-[#111315]">DHL Shipping Quote</h2>
                    @if($order->hasShippingCost())
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $order->isShippingPaid() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                            {{ $order->isShippingPaid() ? 'Paid' : 'Unpaid' }}
                        </span>
                    @endif
                </div>

                <form action="{{ route('admin.orders.updateShipping', $order->id) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="shipping_cost" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">DHL Base Cost (RWF)</label>
                        <input type="number" id="shipping_cost" name="shipping_cost" min="0" step="1" required
                               x-model="baseCost"
                               placeholder="e.g. 15000"
                               class="w-full h-9 px-3 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059] tabular-nums">
                    </div>

                    <div class="rounded-lg bg-stone-50 border border-stone-200/70 p-3 text-xs space-y-1 tabular-nums">
                        <div class="flex justify-between text-stone-500">
                            <span>Base DHL Cost</span>
                            <span x-text="fmt(Math.round(parseFloat(baseCost) || 0)) + ' RWF'"></span>
                        </div>
                        <div class="flex justify-between text-stone-500">
                            <span>Service Fee (5%)</span>
                            <span x-text="fmt(fee) + ' RWF'"></span>
                        </div>
                        <div class="flex justify-between font-bold text-[#111315] pt-1 border-t border-stone-200">
                            <span>Customer Pays</span>
                            <span x-text="fmt(total) + ' RWF'"></span>
                        </div>
                    </div>

                    <div>
                        <label for="shipping_notes" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Tracking / Delivery Notes</label>
                        <textarea id="shipping_notes" name="shipping_notes" rows="2" placeholder="DHL tracking #, courier info..."
                                  class="w-full px-3 py-2 text-xs border border-stone-200 rounded-lg focus:outline-none focus:border-[#C5A059] resize-none">{{ old('shipping_notes', $order->shipping_notes) }}</textarea>
                    </div>

                    <button type="submit" class="w-full h-9 rounded-lg bg-[#C5A059] hover:bg-[#A98643] text-[#111315] text-xs font-semibold transition-colors">
                        {{ $order->hasShippingCost() ? 'Update Shipping & Notify Customer' : 'Set Shipping Quote & Email Customer' }}
                    </button>
                </form>

                @if($order->hasShippingCost() && !$order->isShippingPaid())
                    <form action="{{ route('admin.orders.markShippingPaid', $order->id) }}" method="POST" class="mt-3 pt-3 border-t border-stone-100"
                          onsubmit="return confirm('Mark DHL shipping as paid manually?');">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="w-full h-8 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-medium transition-colors">
                            <i class="fas fa-check mr-1"></i> Mark Shipping Paid Manually
                        </button>
                    </form>
                @endif
            </div>

            {{-- Customer & Delivery Address Card --}}
            <div class="bg-white border border-stone-200/90 rounded-xl p-5 space-y-4">
                <h2 class="text-sm font-display font-semibold text-[#111315]">Customer &amp; Delivery</h2>

                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-stone-400">Name</span>
                        <span class="font-medium text-[#111315] text-right">{{ $order->customer_name ?? $order->user?->name ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-stone-400">Phone</span>
                        <span class="font-medium text-[#111315] text-right font-mono">{{ $order->customer_phone ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-stone-400">Email</span>
                        <span class="font-medium text-[#111315] text-right break-all">{{ $order->customer_email ?? $order->user?->email ?? '—' }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-stone-100">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Order Shipping Address</span>
                        @if($order->shipping_address)
                            <button type="button"
                                    @click="navigator.clipboard?.writeText({{ json_encode($order->shipping_address) }}); copiedAddr = true; setTimeout(() => copiedAddr = false, 1800)"
                                    class="text-[11px] font-medium text-[#A98643] hover:underline">
                                <span x-text="copiedAddr ? 'Copied!' : 'Copy'"></span>
                            </button>
                        @endif
                    </div>
                    @if($order->shipping_address)
                        <p class="text-xs text-stone-700 bg-stone-50 border border-stone-200/70 rounded-lg p-3 leading-relaxed">{{ $order->shipping_address }}</p>
                    @else
                        <p class="text-xs text-stone-400 italic">No shipping address recorded on order.</p>
                    @endif
                </div>

                @if($savedAddresses->isNotEmpty())
                    <div class="pt-3 border-t border-stone-100 space-y-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Saved Addresses ({{ $savedAddresses->count() }})</div>
                        @foreach($savedAddresses->take(2) as $addr)
                            <div class="text-[11px] text-stone-600 bg-stone-50 rounded-lg p-2.5 border border-stone-200/60">
                                <div class="flex items-center justify-between font-semibold text-[#111315] mb-0.5">
                                    <span>{{ $addr->name }}</span>
                                    @if($addr->is_default)
                                        <span class="text-[9px] uppercase px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800">Default</span>
                                    @endif
                                </div>
                                <div>{{ $addr->address_line_1 }}{{ $addr->address_line_2 ? ', ' . $addr->address_line_2 : '' }}</div>
                                <div>{{ $addr->city }}{{ $addr->state ? ', ' . $addr->state : '' }} · {{ $addr->country }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Danger Zone --}}
            <div class="bg-white border border-rose-200/80 rounded-xl p-5 flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-rose-700">Delete Order</div>
                    <div class="text-[11px] text-stone-500">Permanently remove order and items.</div>
                </div>
                <button type="button" @click="deleteModal = true"
                        class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold transition-colors">
                    Delete
                </button>
            </div>

        </div>
    </div>

    {{-- Delete Modal --}}
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4" @click.self="deleteModal = false">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <h3 class="text-sm font-display font-bold text-[#111315]">Delete Order {{ $displayId }}?</h3>
            <p class="text-xs text-stone-600 mt-2">This will permanently erase the order, its line items, and its status history. This cannot be undone.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="deleteModal = false" class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700">Cancel</button>
                <form action="{{ route('admin.orders.destroy', $order->id) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Confirm Delete</button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
