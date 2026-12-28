<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    private function seedStoreData(): array
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Aline Mukamana',
            'email' => 'aline@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $category = Category::create(['name' => 'Skincare']);

        $product = Product::create([
            'name' => 'Glow Vitamin C Serum',
            'express_price' => 25000,
            'standard_price' => 20000,
            'shipping_type' => 'both',
            'stock' => 3, // low stock -> alerts
            'category_id' => $category->id,
            'images' => ['products/serum.jpg'],
        ]);

        $paidOrder = Order::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '0788000001',
            'total' => 40000,
            'payment_method' => 'weflexfy',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'is_paid' => true,
            'paid_at' => now(),
            'shipping_cost' => 5000,
            'shipping_paid' => true,
            'shipping_paid_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 20000,
        ]);

        $pendingOrder = Order::create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '0788000001',
            'total' => 25000,
            'payment_method' => 'weflexfy',
            'status' => 'pending_payment',
            'payment_status' => 'pending',
            'is_paid' => false,
        ]);

        Review::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'rating' => 5,
            'title' => 'Amazing serum',
            'review' => 'Loved the texture and results.',
            'verified_purchase' => true,
            'status' => 'pending',
        ]);

        return compact('admin', 'customer', 'category', 'product', 'paidOrder', 'pendingOrder');
    }

    public function test_non_admin_cannot_access_admin_dashboard_or_analytics(): void
    {
        $data = $this->seedStoreData();

        $this->actingAs($data['customer'])->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/api/analytics')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/api/quick-search?q=serum')->assertStatus(403);
        $this->actingAs($data['customer'])->get('/admin/analytics/export')->assertStatus(403);
    }

    public function test_admin_dashboard_renders_new_layout_and_sidebar_correctly(): void
    {
        $data = $this->seedStoreData();

        $response = $this->actingAs($data['admin'])->get('/admin/dashboard');

        $response->assertStatus(200)
            ->assertSee('Executive Dashboard')
            ->assertSee('Commerce Suite')
            ->assertSee('Store Overview')
            ->assertSee('Gross Revenue')
            ->assertSee('Unique Visitors')
            ->assertSee('Storefront Funnel')
            ->assertSee('Hourly Traffic Pattern')
            ->assertSee('Inventory & Stock Health')
            ->assertSee('Glow Vitamin C Serum');
    }

    public function test_visitor_tracking_middleware_records_storefront_hits_and_skips_admin_and_bots(): void
    {
        $data = $this->seedStoreData();

        // Human mobile visit to product page
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
            'Referer' => 'https://google.com/search?q=diva+house',
        ])->get('/product/' . $data['product']->slug)->assertStatus(200);

        // Human desktop visit to about page
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0.0.0 Safari/537.36',
        ])->get('/about')->assertStatus(200);

        // Bot visit should be flagged as bot
        $this->withHeaders([
            'User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        ])->get('/about')->assertStatus(200);

        // Admin visit must NOT be recorded in site_visits
        $this->actingAs($data['admin'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0.0.0 Safari/537.36'])
            ->get('/admin/dashboard')
            ->assertStatus(200);

        $this->assertEquals(2, SiteVisit::human()->count());
        $this->assertEquals(1, SiteVisit::where('is_bot', true)->count());

        $productVisit = SiteVisit::human()->where('page_type', 'product')->first();
        $this->assertNotNull($productVisit);
        $this->assertEquals($data['product']->id, $productVisit->product_id);
        $this->assertEquals('mobile', $productVisit->device_type);
        $this->assertEquals('Safari', $productVisit->browser);
        $this->assertEquals('iOS', $productVisit->os);
        $this->assertEquals('google.com', $productVisit->referrer_domain);
    }

    public function test_analytics_api_returns_expected_metrics_across_ranges(): void
    {
        $data = $this->seedStoreData();

        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0.0.0 Safari/537.36',
        ])->get('/product/' . $data['product']->slug)->assertStatus(200);

        foreach (['today', '7d', '30d', '90d', '12m', 'all'] as $range) {
            $res = $this->actingAs($data['admin'])->getJson('/admin/api/analytics?range=' . $range);
            $res->assertStatus(200)
                ->assertJsonPath('period.range', $range)
                ->assertJsonPath('kpis.gross_revenue.value', 65000)
                ->assertJsonPath('kpis.gross_revenue.collected', 40000)
                ->assertJsonPath('kpis.orders.value', 2)
                ->assertJsonPath('kpis.visitors.unique_visitors', 1)
                ->assertJsonPath('kpis.visitors.page_views', 1)
                ->assertJsonPath('catalog_and_sales.inventory.low_stock_count', 1);
        }
    }

    public function test_quick_search_and_csv_export_work(): void
    {
        $data = $this->seedStoreData();

        $searchRes = $this->actingAs($data['admin'])
            ->getJson('/admin/api/quick-search?q=Serum');
        $searchRes->assertStatus(200)
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.label', 'Glow Vitamin C Serum');

        $csvRes = $this->actingAs($data['admin'])
            ->get('/admin/analytics/export?range=30d');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
    }

    public function test_dashboard_and_storefront_stay_resilient_if_site_visits_table_is_missing(): void
    {
        $data = $this->seedStoreData();

        Schema::dropIfExists('site_visits');

        $this->get('/about')->assertStatus(200);

        $this->actingAs($data['admin'])
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Activate Visitor Tracking');
    }

    public function test_setup_visitor_tracking_endpoint_recreates_table_when_missing(): void
    {
        $data = $this->seedStoreData();
        Schema::dropIfExists('site_visits');
        $this->assertFalse(Schema::hasTable('site_visits'));

        $this->actingAs($data['admin'])
            ->post('/admin/analytics/setup')
            ->assertRedirect();

        $this->assertTrue(Schema::hasTable('site_visits'));
    }

    public function test_all_admin_sections_render_cleanly_with_redesigned_sidebar(): void
    {
        $data = $this->seedStoreData();

        $routes = [
            '/admin/dashboard',
            '/admin/orders',
            '/admin/orders/' . $data['paidOrder']->id,
            '/admin/products',
            '/admin/categories',
            '/admin/brands',
            '/admin/users',
            '/admin/coupons',
            '/admin/banners',
            '/admin/reviews',
            '/admin/newsletter',
            '/admin/bulk-import',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($data['admin'])
                ->get($uri)
                ->assertStatus(200)
                ->assertSee('Commerce Suite');
        }
    }
}
