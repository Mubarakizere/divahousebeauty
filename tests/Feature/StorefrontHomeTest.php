<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontHomeTest extends TestCase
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

    public function test_homepage_renders_single_line_category_slider_sister_sites_and_seo(): void
    {
        $customer = User::create([
            'name' => 'Claudine N.',
            'email' => 'claudine@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $skincare = Category::create(['name' => 'Skincare']);
        $makeup = Category::create(['name' => 'Makeup']);

        $cerave = Brand::create(['name' => 'CeraVe', 'category_id' => $skincare->id]);
        $fenty = Brand::create(['name' => 'Fenty Beauty', 'category_id' => $makeup->id]);

        $cleanser = Product::create([
            'name' => 'CeraVe Foaming Facial Cleanser',
            'express_price' => 24000,
            'standard_price' => 20000,
            'shipping_type' => 'both',
            'stock' => 15,
            'category_id' => $skincare->id,
            'brand_id' => $cerave->id,
            'images' => ['products/cerave.webp'],
        ]);

        $gloss = Product::create([
            'name' => 'Gloss Bomb Universal Lip Luminizer',
            'express_price' => 30000,
            'standard_price' => 26000,
            'shipping_type' => 'both',
            'stock' => 8,
            'category_id' => $makeup->id,
            'brand_id' => $fenty->id,
            'images' => ['products/fenty.webp'],
        ]);

        DB::table('promotions')->insert([
            'name' => 'Weekend Glow Promo',
            'product_id' => $gloss->id,
            'discount_percentage' => 15,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDays(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Review::create([
            'product_id' => $cleanser->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Amazing cleanser!',
            'status' => 'approved',
        ]);

        Banner::create([
            'name' => 'Hero Luxury Glow',
            'title' => 'Radiance Curated for You',
            'subtitle' => 'Authentic Beauty Arrivals',
            'position' => 'hero_main',
            'image' => 'banners/hero.webp',
            'link' => '/category/skincare',
            'link_text' => 'Shop Skincare',
            'is_active' => true,
            'order' => 0,
            'target' => '_self',
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        $html = $response->getContent();

        // 1. Smart scroll header present
        $response->assertSee('id="site-header"', false);
        $response->assertSee('smartHeader()', false);
        $response->assertSee('-translate-y-full', false);

        // 2. Single-line horizontal category slider with left/right arrows (no 2-row stack)
        $response->assertSee('Shop by Category', false);
        $response->assertSee('Scroll categories left', false);
        $response->assertSee('Scroll categories right', false);
        $response->assertSee('flex-nowrap', false);
        $response->assertDontSee('grid-rows-2', false);
        $response->assertSee(route('category.show', $skincare->slug), false);
        $response->assertSee(route('brand.show', $cerave->slug), false);

        // 3. Editorial promotions for sister sites (ihuriro + academy)
        $response->assertSee('https://ihuriro.divahousebeauty.com/', false);
        $response->assertSee('https://academy.divahousebeauty.com/', false);
        $response->assertSee('Ihuriro Studio Booking', false);
        $response->assertSee('Diva House Beauty Academy', false);

        // 4. Merchandising sections populated
        $response->assertSee('New Arrivals');
        $response->assertSee('On Sale');
        $response->assertSee('Best Sellers');

        // 5. Removed Diva Promise & bloat, clean SEO
        $response->assertDontSee('The Diva Promise');
        $this->assertEquals(1, substr_count($html, '<h1'), 'Homepage must contain exactly one <h1> tag.');
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('<script type="application/ld+json">', false);
        $response->assertDontSee('bootstrap.min.css', false);
        $response->assertDontSee('Please select your preferred currency');
    }
}
