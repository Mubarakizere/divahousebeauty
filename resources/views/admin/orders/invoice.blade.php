<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->masked_order_id ?: ('#' . $order->id) }} — Diva House Beauty</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .invoice-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; }
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
@php
    $displayId = $order->masked_order_id ?: ('#' . $order->id);
    $itemsSubtotal = $order->subtotal > 0
        ? (float) $order->subtotal
        : (float) $order->items->sum(fn ($i) => (float) $i->price * (int) $i->quantity);
    $discountAmount = (float) ($order->discount ?? 0);
@endphp
<body class="bg-stone-100 text-stone-900 antialiased py-8 px-4">

    {{-- Top Print Toolbar --}}
    <div class="no-print max-w-3xl mx-auto mb-4 flex items-center justify-between">
        <a href="{{ route('admin.orders.show', $order->id) }}"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
            ← Back to Order
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0F1115] text-white text-xs font-semibold hover:bg-zinc-800">
            Print / Save PDF
        </button>
    </div>

    {{-- Invoice Sheet --}}
    <div class="invoice-sheet max-w-3xl mx-auto bg-white border border-stone-200 rounded-xl shadow-sm p-8 sm:p-10">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 pb-8 border-b border-stone-200">
            <div>
                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/images/logo-icon.png') }}" alt="Diva House Beauty" class="w-9 h-9 object-contain" onerror="this.style.display='none'">
                    <div>
                        <div class="text-lg font-bold tracking-tight text-stone-900">DIVA HOUSE BEAUTY</div>
                        <div class="text-[11px] uppercase tracking-widest text-[#A98643] font-semibold">Order Invoice &amp; Packing Slip</div>
                    </div>
                </div>
                <div class="text-xs text-stone-500 mt-3 space-y-0.5">
                    <div>Kigali, Rwanda</div>
                    <div>{{ config('app.url') }}</div>
                </div>
            </div>

            <div class="sm:text-right space-y-1 text-xs">
                <div class="text-[11px] uppercase tracking-wider text-stone-400 font-semibold">Invoice Number</div>
                <div class="text-base font-mono font-bold text-stone-900">{{ $displayId }}</div>
                <div class="text-stone-500">Internal Ref: #{{ $order->id }}</div>
                <div class="text-stone-500">Date: {{ $order->created_at?->format('M j, Y H:i') ?? '—' }}</div>
                <div class="pt-1">
                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $order->is_paid ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $order->is_paid ? 'PAID' : 'UNPAID' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Customer & Delivery --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-6 border-b border-stone-200 text-xs">
            <div>
                <div class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold mb-1.5">Billed To</div>
                <div class="font-semibold text-stone-900 text-sm">{{ $order->customer_name ?? $order->user?->name ?? 'Guest Customer' }}</div>
                @if($order->customer_email || $order->user?->email)
                    <div class="text-stone-600 mt-0.5">{{ $order->customer_email ?? $order->user?->email }}</div>
                @endif
                @if($order->customer_phone)
                    <div class="text-stone-600 mt-0.5 font-mono">{{ $order->customer_phone }}</div>
                @endif
            </div>

            <div>
                <div class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold mb-1.5">Shipping &amp; Payment</div>
                <div class="text-stone-700 leading-relaxed">{{ $order->shipping_address ?: 'No shipping address recorded.' }}</div>
                <div class="text-stone-500 mt-2">
                    Method: <strong class="text-stone-800">{{ strtoupper($order->payment_method ?: 'Standard') }}</strong>
                    @if($order->transaction_id)
                        · Tx: <span class="font-mono">{{ $order->transaction_id }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Line Items --}}
        <div class="py-6">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b border-stone-200 text-[10px] uppercase tracking-wider text-stone-400">
                        <th class="text-left py-2.5">Item</th>
                        <th class="text-right py-2.5">Unit Price</th>
                        <th class="text-center py-2.5">Qty</th>
                        <th class="text-right py-2.5">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($order->items as $item)
                        <tr>
                            <td class="py-3 pr-4">
                                <div class="font-semibold text-stone-900">{{ $item->product?->name ?? 'Deleted Product' }}</div>
                                <div class="text-[10px] text-stone-400">SKU/ID #{{ $item->product_id }}</div>
                            </td>
                            <td class="py-3 text-right tabular-nums text-stone-600">{{ number_format($item->price, 0) }} RWF</td>
                            <td class="py-3 text-center tabular-nums font-medium">{{ $item->quantity }}</td>
                            <td class="py-3 text-right tabular-nums font-semibold text-stone-900">{{ number_format($item->line_total, 0) }} RWF</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Totals --}}
        <div class="border-t border-stone-200 pt-5 flex justify-end">
            <div class="w-full sm:w-72 space-y-2 text-xs tabular-nums">
                <div class="flex justify-between text-stone-600">
                    <span>Items Subtotal</span>
                    <span>{{ number_format($itemsSubtotal, 0) }} RWF</span>
                </div>
                @if($discountAmount > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Discount</span>
                        <span>-{{ number_format($discountAmount, 0) }} RWF</span>
                    </div>
                @endif
                <div class="flex justify-between font-semibold text-stone-900">
                    <span>Product Total</span>
                    <span>{{ number_format($order->total, 0) }} RWF</span>
                </div>
                @if($order->hasShippingCost())
                    <div class="flex justify-between text-stone-600 pt-2 border-t border-stone-100">
                        <span>DHL Shipping + 5% Fee</span>
                        <span>{{ number_format($order->shipping_total, 0) }} RWF ({{ $order->isShippingPaid() ? 'Paid' : 'Due' }})</span>
                    </div>
                @endif
                <div class="flex justify-between text-sm font-bold text-stone-900 pt-2 border-t border-stone-300">
                    <span>Grand Total</span>
                    <span>{{ number_format($order->grand_total, 0) }} RWF</span>
                </div>
            </div>
        </div>

        @if($order->shipping_notes)
            <div class="mt-6 pt-4 border-t border-stone-100 text-xs text-stone-600">
                <strong>Shipping / Tracking Notes:</strong> {{ $order->shipping_notes }}
            </div>
        @endif

        <div class="mt-10 pt-4 border-t border-stone-100 text-center text-[11px] text-stone-400">
            Thank you for shopping with Diva House Beauty.
        </div>
    </div>

</body>
</html>
