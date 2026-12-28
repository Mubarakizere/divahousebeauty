<?php

namespace App\Http\Controllers\Admin;

use App\Events\OrderStatusChanged;
use App\Http\Controllers\Controller;
use App\Mail\OrderShipped;
use App\Mail\OrderStatusMail;
use App\Mail\ShippingCostSet;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public const STATUS_OPTIONS = [
        'pending' => 'Pending',
        'pending_payment' => 'Pending Payment',
        'confirmed' => 'Confirmed',
        'paid' => 'Paid',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for Delivery',
        'delivered' => 'Delivered',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'refunded' => 'Refunded',
        'failed' => 'Failed',
    ];

    private const TAB_STATUS_GROUPS = [
        'pending' => ['pending', 'pending_payment'],
        'confirmed' => ['confirmed', 'paid'],
        'processing' => ['processing'],
        'shipped' => ['shipped', 'out_for_delivery'],
        'completed' => ['completed', 'delivered'],
        'cancelled' => ['cancelled', 'refunded', 'failed'],
    ];

    /**
     * Show list of orders with summary metrics, tabs, filters, and sorting.
     */
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);

        $orders = $query->paginate(15)->withQueryString();
        $rowStart = ($orders->currentPage() - 1) * $orders->perPage();

        // Tab & KPI summary counts across all orders
        $allOrders = Order::all(['id', 'status', 'is_paid', 'total', 'shipping_cost', 'shipping_paid']);
        $excluded = ['cancelled', 'failed', 'refunded'];

        $stats = [
            'total_orders' => $allOrders->count(),
            'total_revenue' => (float) $allOrders->reject(fn ($o) => in_array($o->status, $excluded, true))->sum('total'),
            'paid_revenue' => (float) $allOrders->where('is_paid', true)->sum('total'),
            'unpaid_count' => $allOrders->where('is_paid', false)->reject(fn ($o) => in_array($o->status, $excluded, true))->count(),
            'open_count' => $allOrders->whereIn('status', ['pending', 'pending_payment', 'confirmed', 'paid', 'processing'])->count(),
            'shipping_quote_needed' => $allOrders->where('is_paid', true)->filter(fn ($o) => (float) $o->shipping_cost <= 0 && !in_array($o->status, ['completed', 'delivered', 'cancelled'], true))->count(),
            'shipping_unpaid' => $allOrders->filter(fn ($o) => (float) $o->shipping_cost > 0 && !$o->shipping_paid)->count(),
            'shipping_collected' => (float) $allOrders->where('shipping_paid', true)->sum('shipping_cost'),
        ];

        $tabCounts = [
            'all' => $allOrders->count(),
        ];
        foreach (self::TAB_STATUS_GROUPS as $tab => $statuses) {
            $tabCounts[$tab] = $allOrders->whereIn('status', $statuses)->count();
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'rowStart' => $rowStart,
            'stats' => $stats,
            'tabCounts' => $tabCounts,
            'statusOptions' => self::STATUS_OPTIONS,
            'filters' => [
                'search' => trim((string) $request->input('search', '')),
                'tab' => (string) $request->input('tab', 'all'),
                'status' => (string) $request->input('status', ''),
                'payment' => (string) $request->input('payment', ''),
                'shipping' => (string) $request->input('shipping', ''),
                'date_from' => (string) $request->input('date_from', ''),
                'date_to' => (string) $request->input('date_to', ''),
                'sort' => (string) $request->input('sort', 'latest'),
            ],
        ]);
    }

    /**
     * Show single order details, items, payments, shipping, and timeline.
     */
    public function show($id)
    {
        $relations = ['items.product', 'user.addresses'];
        if (Schema::hasTable('order_status_histories')) {
            $relations[] = 'statusHistories.updatedBy';
        }
        if (Schema::hasTable('payments')) {
            $relations[] = 'payments.transfers';
        }

        $order = Order::with($relations)->findOrFail($id);

        return view('admin.orders.show', [
            'order' => $order,
            'statusOptions' => self::STATUS_OPTIONS,
        ]);
    }

    /**
     * Printable invoice and packing slip for an order.
     */
    public function invoice($id)
    {
        $order = Order::with(['items.product', 'user.addresses'])->findOrFail($id);

        return view('admin.orders.invoice', compact('order'));
    }

    /**
     * Export filtered orders (or selected IDs) to CSV.
     */
    public function exportCsv(Request $request, ?array $selectedIds = null): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request);
        if (!empty($selectedIds)) {
            $query->whereIn('id', $selectedIds);
        }
        $orders = $query->get();

        $filename = 'diva-house-orders-' . now()->format('Y-m-d-His') . '.csv';

        return response()->stream(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Order ID',
                'Masked ID',
                'Customer Name',
                'Customer Email',
                'Customer Phone',
                'Shipping Address',
                'Items Count',
                'Items Summary',
                'Status',
                'Paid',
                'Payment Method',
                'Transaction ID',
                'Product Total (RWF)',
                'DHL Base Shipping (RWF)',
                'Shipping Total incl. 5% (RWF)',
                'Shipping Paid',
                'Grand Total (RWF)',
                'Created At',
            ]);

            foreach ($orders as $order) {
                $itemsSummary = $order->items->map(function ($item) {
                    $name = $item->product?->name ?? 'Deleted Product';
                    return "{$name} x{$item->quantity}";
                })->implode('; ');

                fputcsv($out, [
                    $order->id,
                    $order->masked_order_id ?: $order->order_number,
                    $order->customer_name ?? $order->user?->name ?? 'Guest',
                    $order->customer_email ?? $order->user?->email ?? '',
                    $order->customer_phone ?? '',
                    $order->shipping_address ?? '',
                    $order->items->sum('quantity'),
                    $itemsSummary,
                    $order->status,
                    $order->is_paid ? 'Yes' : 'No',
                    $order->payment_method ?? '',
                    $order->transaction_id ?? '',
                    (float) $order->total,
                    (float) ($order->shipping_cost ?? 0),
                    (float) $order->shipping_total,
                    $order->shipping_paid ? 'Yes' : 'No',
                    (float) $order->grand_total,
                    $order->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Bulk actions on selected orders.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:orders,id'],
            'action' => ['required', 'string'],
        ]);

        $ids = $validated['order_ids'];
        $action = $validated['action'];

        if ($action === 'export') {
            return $this->exportCsv($request, $ids);
        }

        $orders = Order::whereIn('id', $ids)->get();
        $updated = 0;

        if ($action === 'mark_paid') {
            foreach ($orders as $order) {
                if (!$order->is_paid) {
                    $oldStatus = $order->status;
                    $order->is_paid = true;
                    $order->paid_at = now();
                    if (Schema::hasColumn('orders', 'payment_status')) {
                        $order->payment_status = 'paid';
                    }
                    if (in_array($order->status, ['pending', 'pending_payment'], true)) {
                        $order->status = 'confirmed';
                    }
                    $order->save();
                    $this->recordHistory($order, $oldStatus, $order->status, 'Marked as paid via bulk action.');
                    $updated++;
                }
            }

            return back()->with('success', "Marked {$updated} order(s) as paid.");
        }

        if (str_starts_with($action, 'status:')) {
            $targetStatus = substr($action, 7);
            if (!array_key_exists($targetStatus, self::STATUS_OPTIONS)) {
                return back()->with('error', 'Invalid bulk status selected.');
            }

            foreach ($orders as $order) {
                if ($order->status !== $targetStatus) {
                    $oldStatus = $order->status;
                    $order->status = $targetStatus;
                    $order->save();
                    $this->recordHistory($order, $oldStatus, $targetStatus, 'Updated via bulk action.');
                    $updated++;
                }
            }

            return back()->with('success', "Updated {$updated} order(s) to " . self::STATUS_OPTIONS[$targetStatus] . '.');
        }

        return back()->with('error', 'Unsupported bulk action.');
    }

    /**
     * Update order status, record history, and optionally email the customer.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(self::STATUS_OPTIONS))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'notify_customer' => ['nullable', 'boolean'],
        ]);

        $order = Order::with(['user', 'items.product'])->findOrFail($id);
        $oldStatus = $order->status;
        $newStatus = $request->input('status');
        $notes = trim((string) $request->input('notes', '')) ?: null;

        $order->status = $newStatus;
        $order->save();

        $this->recordHistory($order, $oldStatus, $newStatus, $notes);

        if (class_exists(OrderStatusChanged::class)) {
            event(new OrderStatusChanged($order, $oldStatus, $newStatus));
        }

        $emailNotice = '';
        if ($request->boolean('notify_customer')) {
            $recipient = $order->customer_email ?: $order->user?->email;
            if (!empty($recipient)) {
                try {
                    if ($newStatus === 'shipped' && class_exists(OrderShipped::class)) {
                        Mail::to($recipient)->send(new OrderShipped($order));
                        $emailNotice = ' Customer notified via shipping email.';
                    } elseif (class_exists(OrderStatusMail::class) && $order->user) {
                        Mail::to($recipient)->send(new OrderStatusMail($order));
                        $emailNotice = ' Customer notified via email.';
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Failed to send order status notification', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                    $emailNotice = ' (Email notification failed to send.)';
                }
            }
        }

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Order status updated to ' . (self::STATUS_OPTIONS[$newStatus] ?? $newStatus) . '.' . $emailNotice);
    }

    /**
     * Add an internal timeline note without changing order status.
     */
    public function addNote(Request $request, $id)
    {
        $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $order = Order::findOrFail($id);
        $this->recordHistory($order, $order->status, $order->status, trim($request->input('notes')));

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Internal note added to order timeline.');
    }

    /**
     * Mark order as paid (with optional method and transaction reference).
     */
    public function markPaid(Request $request, $id)
    {
        $request->validate([
            'payment_method' => ['nullable', 'string', 'max:100'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
        ]);

        $order = Order::findOrFail($id);
        $oldStatus = $order->status;

        $order->is_paid = true;
        $order->paid_at = $order->paid_at ?? now();

        if (Schema::hasColumn('orders', 'payment_status')) {
            $order->payment_status = 'paid';
        }
        if ($request->filled('payment_method')) {
            $order->payment_method = $request->input('payment_method');
        }
        if ($request->filled('transaction_id')) {
            if (Schema::hasColumn('orders', 'transaction_id')) {
                $order->transaction_id = $request->input('transaction_id');
            } elseif (Schema::hasColumn('orders', 'payment_token')) {
                $order->payment_token = $request->input('transaction_id');
            }
        }

        if (in_array($order->status, ['pending', 'pending_payment'], true)) {
            $order->status = 'confirmed';
        }

        $order->save();

        $note = 'Order marked as paid by admin.';
        if ($request->filled('transaction_id')) {
            $note .= ' Ref: ' . $request->input('transaction_id');
        }
        $this->recordHistory($order, $oldStatus, $order->status, $note);

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Order marked as paid.');
    }

    /**
     * Update shipping cost for an order (admin enters DHL base cost).
     * Customer will pay base + 5% service fee.
     */
    public function updateShippingCost(Request $request, $id)
    {
        $request->validate([
            'shipping_cost' => ['required', 'numeric', 'min:0'],
            'shipping_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = Order::findOrFail($id);

        $order->update([
            'shipping_cost' => $request->input('shipping_cost'),
            'shipping_notes' => $request->input('shipping_notes'),
        ]);

        $this->recordHistory(
            $order,
            $order->status,
            $order->status,
            'Shipping cost set to RWF ' . number_format((float) $request->input('shipping_cost'), 0) .
            ' (customer pays RWF ' . number_format($order->shipping_total, 0) . ' incl. 5% fee)'
        );

        $mailStatus = 'Email sent to customer.';
        try {
            $recipient = $order->customer_email ?: $order->user?->email;
            if (!empty($recipient)) {
                Mail::to($recipient)->send(new ShippingCostSet($order));
            } else {
                $mailStatus = 'No customer email on file.';
            }
        } catch (\Throwable $e) {
            \Log::warning('Failed to send shipping cost email', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            $mailStatus = 'Customer email could not be sent.';
        }

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Shipping cost updated. Customer pays RWF ' . number_format($order->shipping_total, 0) . ' (incl. 5% fee). ' . $mailStatus);
    }

    /**
     * Manually mark shipping payment as paid (e.g. offline MoMo or cash).
     */
    public function markShippingPaid(Request $request, $id)
    {
        $request->validate([
            'shipping_transaction_id' => ['nullable', 'string', 'max:255'],
        ]);

        $order = Order::findOrFail($id);
        if (!$order->hasShippingCost()) {
            return redirect()
                ->route('admin.orders.show', $order->id)
                ->with('error', 'Set a DHL shipping cost before marking shipping as paid.');
        }

        $order->update([
            'shipping_paid' => true,
            'shipping_paid_at' => $order->shipping_paid_at ?? now(),
            'shipping_transaction_id' => $request->input('shipping_transaction_id') ?: ($order->shipping_transaction_id ?: 'MANUAL-' . strtoupper(uniqid())),
        ]);

        $this->recordHistory(
            $order,
            $order->status,
            $order->status,
            'Shipping payment (RWF ' . number_format($order->shipping_total, 0) . ') marked as paid by admin.'
        );

        return redirect()
            ->route('admin.orders.show', $order->id)
            ->with('success', 'Shipping payment marked as paid.');
    }

    /**
     * Delete an order completely.
     */
    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->items()->delete();
        if (Schema::hasTable('order_status_histories')) {
            $order->statusHistories()->delete();
        }
        $order->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Order deleted successfully.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $tab = (string) $request->input('tab', 'all');
        $status = (string) $request->input('status', '');
        $payment = (string) $request->input('payment', '');
        $shipping = (string) $request->input('shipping', '');
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');
        $sort = (string) $request->input('sort', 'latest');

        $query = Order::query()->with(['user', 'items.product']);

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_phone', 'LIKE', "%{$search}%")
                    ->orWhere('customer_email', 'LIKE', "%{$search}%")
                    ->orWhere('masked_order_id', 'LIKE', "%{$search}%")
                    ->orWhere('payment_token', 'LIKE', "%{$search}%")
                    ->when(Schema::hasColumn('orders', 'transaction_id'), fn (Builder $q) => $q->orWhere('transaction_id', 'LIKE', "%{$search}%"))
                    ->when(Schema::hasColumn('orders', 'shipping_address'), fn (Builder $q) => $q->orWhere('shipping_address', 'LIKE', "%{$search}%"))
                    ->orWhereHas('user', function (Builder $uq) use ($search) {
                        $uq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $inner->orWhere('id', (int) $search);
                }
            });
        }

        // Exact status overrides tab if set; otherwise apply tab group
        if ($status !== '') {
            $query->where('status', $status);
        } elseif ($tab !== '' && $tab !== 'all' && isset(self::TAB_STATUS_GROUPS[$tab])) {
            $query->whereIn('status', self::TAB_STATUS_GROUPS[$tab]);
        }

        if ($payment === 'paid') {
            $query->where('is_paid', true);
        } elseif ($payment === 'unpaid') {
            $query->where('is_paid', false);
        }

        if ($shipping === 'needs_quote') {
            $query->where(function (Builder $q) {
                $q->whereNull('shipping_cost')->orWhere('shipping_cost', '<=', 0);
            });
        } elseif ($shipping === 'awaiting_payment') {
            $query->where('shipping_cost', '>', 0)->where('shipping_paid', false);
        } elseif ($shipping === 'paid') {
            $query->where('shipping_paid', true);
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        match ($sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'total_desc' => $query->orderBy('total', 'desc'),
            'total_asc' => $query->orderBy('total', 'asc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return $query;
    }

    private function recordHistory(Order $order, ?string $from, string $to, ?string $notes = null): void
    {
        if (!Schema::hasTable('order_status_histories')) {
            return;
        }

        $order->statusHistories()->create([
            'status_from' => $from,
            'status_to' => $to,
            'notes' => $notes,
            'updated_by' => auth()->id(),
        ]);
    }
}
