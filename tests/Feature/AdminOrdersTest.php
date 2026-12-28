<?php

namespace Tests\Feature;

use App\Mail\OrderShipped;
use App\Mail\ShippingCostSet;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        return $app;
    }

    private function seedOrders(): array
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Clarisse Uwase',
            'email' => 'clarisse@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $category = Category::create(['name' => 'Makeup']);

        $product = Product::create([
            'name' => 'Velvet Matte Lip Cream',
            'express_price' => 15000,
            'standard_price' => 12000,
            'shipping_type' => 'both',
            'stock' => 20,
            'category_id' => $category->id,
        ]);

        $pendingOrder = Order::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '0788112233',
            'shipping_address' => 'KG 11 Ave, Kigali',
            'total' => 24000,
            'payment_method' => 'weflexfy',
            'status' => 'pending_payment',
            'payment_status' => 'pending',
            'is_paid' => false,
        ]);
        $pendingOrder->forceFill(['notes' => 'Call before delivery'])->save();

        OrderItem::create([
            'order_id' => $pendingOrder->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 12000,
        ]);

        $paidOrder = Order::create([
            'user_id' => $customer->id,
            'customer_name' => 'Diane Kamanzi',
            'customer_email' => 'diane@example.com',
            'customer_phone' => '0788445566',
            'shipping_address' => 'KN 5 Rd, Kigali',
            'total' => 45000,
            'payment_method' => 'weflexfy',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'is_paid' => true,
            'paid_at' => now(),
            'payment_token' => 'WFX-9901',
        ]);

        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => 15000,
        ]);

        Payment::create([
            'order_id' => $paidOrder->id,
            'user_id' => $customer->id,
            'request_token' => 'REQ-TOKEN-1',
            'payment_ref' => 'WFX-9901',
            'amount' => 45000,
            'currency' => 'RWF',
            'payment_method' => 'momo',
            'status' => 'success',
            'payment_type' => 'order',
        ]);

        return compact('admin', 'customer', 'product', 'pendingOrder', 'paidOrder');
    }

    public function test_non_admin_cannot_access_order_management_routes(): void
    {
        $data = $this->seedOrders();

        $this->actingAs($data['customer'])->get('/admin/orders')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/orders/' . $data['pendingOrder']->id)->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/orders/' . $data['pendingOrder']->id . '/invoice')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/orders/export')->assertStatus(403);
        $this->actingAs($data['customer'])->post('/admin/orders/bulk', [])->assertStatus(403);
    }

    public function test_orders_index_filters_tabs_and_search_work(): void
    {
        $data = $this->seedOrders();

        $this->actingAs($data['admin'])
            ->get('/admin/orders')
            ->assertStatus(200)
            ->assertSee('Orders Management')
            ->assertSee($data['pendingOrder']->masked_order_id)
            ->assertSee($data['paidOrder']->masked_order_id);

        // Payment filter
        $this->actingAs($data['admin'])
            ->get('/admin/orders?payment=paid')
            ->assertStatus(200)
            ->assertSee('Diane Kamanzi')
            ->assertDontSee('Clarisse Uwase');

        // Tab filter
        $this->actingAs($data['admin'])
            ->get('/admin/orders?tab=pending')
            ->assertStatus(200)
            ->assertSee('Clarisse Uwase')
            ->assertDontSee('Diane Kamanzi');

        // Search filter
        $this->actingAs($data['admin'])
            ->get('/admin/orders?search=WFX-9901')
            ->assertStatus(200)
            ->assertSee('Diane Kamanzi')
            ->assertDontSee('Clarisse Uwase');
    }

    public function test_order_detail_and_printable_invoice_render_correctly(): void
    {
        $data = $this->seedOrders();

        $this->actingAs($data['admin'])
            ->get('/admin/orders/' . $data['paidOrder']->id)
            ->assertStatus(200)
            ->assertSee('Order Items')
            ->assertSee('Velvet Matte Lip Cream')
            ->assertSee('WFX-9901')
            ->assertSee('DHL Shipping Quote');

        $this->actingAs($data['admin'])
            ->get('/admin/orders/' . $data['pendingOrder']->id)
            ->assertStatus(200)
            ->assertSee('Call before delivery');

        $this->actingAs($data['admin'])
            ->get('/admin/orders/' . $data['paidOrder']->id . '/invoice')
            ->assertStatus(200)
            ->assertSee('DIVA HOUSE BEAUTY')
            ->assertSee($data['paidOrder']->masked_order_id)
            ->assertSee('Velvet Matte Lip Cream');
    }

    public function test_admin_can_update_status_add_note_and_notify_customer(): void
    {
        Mail::fake();
        $data = $this->seedOrders();
        $order = $data['paidOrder'];

        // Update status to shipped with notification
        $this->actingAs($data['admin'])
            ->put('/admin/orders/' . $order->id . '/status', [
                'status' => 'shipped',
                'notes' => 'Handed to DHL rider',
                'notify_customer' => '1',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $order->refresh();
        $this->assertEquals('shipped', $order->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_from' => 'confirmed',
            'status_to' => 'shipped',
            'notes' => 'Handed to DHL rider',
        ]);
        Mail::assertSent(OrderShipped::class);

        // Add internal note without status change
        $this->actingAs($data['admin'])
            ->post('/admin/orders/' . $order->id . '/notes', [
                'notes' => 'Customer verified phone number',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_to' => 'shipped',
            'notes' => 'Customer verified phone number',
        ]);
    }

    public function test_admin_can_mark_paid_set_dhl_shipping_and_mark_shipping_paid(): void
    {
        Mail::fake();
        $data = $this->seedOrders();
        $order = $data['pendingOrder'];

        $this->actingAs($data['admin'])
            ->put('/admin/orders/' . $order->id . '/mark-paid', [
                'payment_method' => 'MTN MoMo',
                'transaction_id' => 'MOMO-7788',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $order->refresh();
        $this->assertTrue($order->is_paid);
        $this->assertEquals('confirmed', $order->status);
        $this->assertEquals('MTN MoMo', $order->payment_method);
        $this->assertEquals('MOMO-7788', $order->transaction_id ?: $order->payment_token);

        // Set DHL shipping cost (10,000 + 5% = 10,500)
        $this->actingAs($data['admin'])
            ->put('/admin/orders/' . $order->id . '/shipping', [
                'shipping_cost' => 10000,
                'shipping_notes' => 'DHL Express AWB-123',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $order->refresh();
        $this->assertEquals(10000.0, (float) $order->shipping_cost);
        $this->assertEquals(10500.0, (float) $order->shipping_total);
        $this->assertEquals(34500.0, (float) $order->grand_total);
        Mail::assertSent(ShippingCostSet::class);

        // Manual shipping settlement
        $this->actingAs($data['admin'])
            ->put('/admin/orders/' . $order->id . '/shipping-paid', [
                'shipping_transaction_id' => 'SHIP-MOMO-1',
            ])
            ->assertRedirect('/admin/orders/' . $order->id);

        $order->refresh();
        $this->assertTrue($order->shipping_paid);
        $this->assertEquals('SHIP-MOMO-1', $order->shipping_transaction_id);
    }

    public function test_bulk_actions_csv_export_and_delete_order_work(): void
    {
        $data = $this->seedOrders();

        // Bulk mark paid
        $this->actingAs($data['admin'])
            ->post('/admin/orders/bulk', [
                'order_ids' => [$data['pendingOrder']->id],
                'action' => 'mark_paid',
            ])
            ->assertRedirect();

        $this->assertTrue($data['pendingOrder']->fresh()->is_paid);

        // Bulk status change
        $this->actingAs($data['admin'])
            ->post('/admin/orders/bulk', [
                'order_ids' => [$data['pendingOrder']->id, $data['paidOrder']->id],
                'action' => 'status:processing',
            ])
            ->assertRedirect();

        $this->assertEquals('processing', $data['pendingOrder']->fresh()->status);
        $this->assertEquals('processing', $data['paidOrder']->fresh()->status);

        // CSV Export
        $csvRes = $this->actingAs($data['admin'])->get('/admin/orders/export');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        // Delete order
        $this->actingAs($data['admin'])
            ->delete('/admin/orders/' . $data['pendingOrder']->id)
            ->assertRedirect('/admin/orders');

        $this->assertDatabaseMissing('orders', ['id' => $data['pendingOrder']->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $data['pendingOrder']->id]);
    }
}
