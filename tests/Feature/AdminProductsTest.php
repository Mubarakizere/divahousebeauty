<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductsTest extends TestCase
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

    private function seedCatalog(): array
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Customer One',
            'email' => 'cust@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $skincare = Category::create(['name' => 'Skincare']);
        $makeup = Category::create(['name' => 'Makeup']);

        $cerave = Brand::create(['name' => 'CeraVe', 'category_id' => $skincare->id]);
        $maybelline = Brand::create(['name' => 'Maybelline', 'category_id' => $makeup->id]);

        $lowStockProduct = Product::create([
            'name' => 'CeraVe Hydrating Cleanser',
            'express_price' => 24000,
            'standard_price' => 19000,
            'shipping_type' => 'both',
            'stock' => 3,
            'category_id' => $skincare->id,
            'brand_id' => $cerave->id,
            'images' => ['products/first.jpg', 'products/second.jpg'],
        ]);

        $outOfStockProduct = Product::create([
            'name' => 'Maybelline Matte Ink',
            'express_price' => 15000,
            'standard_price' => null,
            'shipping_type' => 'express_only',
            'stock' => 0,
            'category_id' => $makeup->id,
            'brand_id' => $maybelline->id,
            'images' => [],
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'total' => 38000,
            'status' => 'confirmed',
            'is_paid' => true,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $lowStockProduct->id,
            'quantity' => 2,
            'price' => 19000,
        ]);

        return compact('admin', 'customer', 'skincare', 'makeup', 'cerave', 'maybelline', 'lowStockProduct', 'outOfStockProduct');
    }

    public function test_non_admin_cannot_access_product_admin_routes(): void
    {
        $data = $this->seedCatalog();

        $this->actingAs($data['customer'])->get('/admin/products')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/products/export')->assertStatus(403);
        $this->actingAs($data['customer'])->post('/admin/products/bulk', [])->assertStatus(403);
        $this->actingAs($data['customer'])->patch('/admin/products/' . $data['lowStockProduct']->slug . '/stock', ['stock' => 5])->assertStatus(403);
        $this->actingAs($data['customer'])->post('/admin/products/' . $data['lowStockProduct']->slug . '/duplicate')->assertStatus(403);
    }

    public function test_products_index_tabs_filters_and_sorting_work(): void
    {
        $data = $this->seedCatalog();

        $this->actingAs($data['admin'])
            ->get('/admin/products')
            ->assertStatus(200)
            ->assertSee('CeraVe Hydrating Cleanser')
            ->assertSee('Maybelline Matte Ink');

        $this->actingAs($data['admin'])
            ->get('/admin/products?stock_status=low_stock')
            ->assertStatus(200)
            ->assertSee('CeraVe Hydrating Cleanser')
            ->assertDontSee('Maybelline Matte Ink');

        $this->actingAs($data['admin'])
            ->get('/admin/products?stock_status=out_of_stock')
            ->assertStatus(200)
            ->assertSee('Maybelline Matte Ink')
            ->assertDontSee('CeraVe Hydrating Cleanser');

        $this->actingAs($data['admin'])
            ->get('/admin/products?stock_status=no_images')
            ->assertStatus(200)
            ->assertSee('Maybelline Matte Ink')
            ->assertDontSee('CeraVe Hydrating Cleanser');

        $this->actingAs($data['admin'])
            ->get('/admin/products?category_id=' . $data['skincare']->id . '&sort=best_selling')
            ->assertStatus(200)
            ->assertSee('CeraVe Hydrating Cleanser')
            ->assertDontSee('Maybelline Matte Ink');
    }

    public function test_create_edit_inline_stock_duplicate_and_image_management(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/first.jpg', 'img1');
        Storage::disk('public')->put('products/second.jpg', 'img2');

        $data = $this->seedCatalog();

        // Create view
        $this->actingAs($data['admin'])->get('/admin/products/create')->assertStatus(200);

        // Store valid product
        $this->actingAs($data['admin'])
            ->post('/admin/products', [
                'name' => 'Nivea Soft Cream',
                'shipping_type' => 'standard_only',
                'standard_price' => 8000,
                'stock' => 25,
                'category_id' => $data['skincare']->id,
                'brand_id' => $data['cerave']->id,
                'description' => 'Daily moisturizing cream.',
            ])
            ->assertRedirect('/admin/products');

        $this->assertDatabaseHas('products', ['name' => 'Nivea Soft Cream', 'stock' => 25]);

        // Reject brand from wrong category
        $this->actingAs($data['admin'])
            ->post('/admin/products', [
                'name' => 'Mismatch Product',
                'shipping_type' => 'standard_only',
                'standard_price' => 5000,
                'stock' => 5,
                'category_id' => $data['skincare']->id,
                'brand_id' => $data['maybelline']->id,
            ])
            ->assertSessionHasErrors('brand_id');

        // Edit view & inline stock JSON update
        $prod = $data['lowStockProduct'];
        $this->actingAs($data['admin'])->get('/admin/products/' . $prod->slug . '/edit')->assertStatus(200);

        $this->actingAs($data['admin'])
            ->patchJson('/admin/products/' . $prod->slug . '/stock', ['stock' => 42])
            ->assertStatus(200)
            ->assertJsonPath('stock', 42);
        $this->assertEquals(42, $prod->fresh()->stock);

        // Set main image (swap index 1 to index 0)
        $this->actingAs($data['admin'])
            ->put('/admin/products/' . $prod->slug . '/images/1/main')
            ->assertRedirect();
        $this->assertEquals(['products/second.jpg', 'products/first.jpg'], $prod->fresh()->images);

        // Delete image at index 1
        $this->actingAs($data['admin'])
            ->delete('/admin/products/' . $prod->slug . '/images/1')
            ->assertRedirect();
        $this->assertEquals(['products/second.jpg'], $prod->fresh()->images);

        // Duplicate product
        $dupRes = $this->actingAs($data['admin'])
            ->post('/admin/products/' . $prod->slug . '/duplicate');
        $dupRes->assertRedirect();
        $this->assertDatabaseHas('products', ['name' => 'CeraVe Hydrating Cleanser (Copy)']);
    }

    public function test_bulk_actions_export_and_import_views_work(): void
    {
        $data = $this->seedCatalog();

        // Bulk set stock
        $this->actingAs($data['admin'])
            ->post('/admin/products/bulk', [
                'product_ids' => [$data['lowStockProduct']->id, $data['outOfStockProduct']->id],
                'action' => 'set_stock',
                'bulk_stock' => 15,
            ])
            ->assertRedirect();

        $this->assertEquals(15, $data['lowStockProduct']->fresh()->stock);
        $this->assertEquals(15, $data['outOfStockProduct']->fresh()->stock);

        // Bulk move category (also clears mismatched brand)
        $this->actingAs($data['admin'])
            ->post('/admin/products/bulk', [
                'product_ids' => [$data['outOfStockProduct']->id],
                'action' => 'move_category',
                'bulk_category_id' => $data['skincare']->id,
            ])
            ->assertRedirect();

        $moved = $data['outOfStockProduct']->fresh();
        $this->assertEquals($data['skincare']->id, $moved->category_id);
        $this->assertNull($moved->brand_id);

        // Export CSV
        $csvRes = $this->actingAs($data['admin'])->get('/admin/products/export');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        // Import view & template
        $this->actingAs($data['admin'])->get('/admin/products-import')->assertStatus(200)->assertSee('CSV Template Columns');
        $this->actingAs($data['admin'])->get('/admin/products-import/template')->assertStatus(200);

        // Bulk delete
        $this->actingAs($data['admin'])
            ->post('/admin/products/bulk', [
                'product_ids' => [$data['outOfStockProduct']->id],
                'action' => 'delete',
            ])
            ->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $data['outOfStockProduct']->id]);
    }
}
