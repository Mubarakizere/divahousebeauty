<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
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

    public function test_homepage_renders_clean_seo_smart_header_showcase_and_sister_site_promos(): void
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

        // 2. SHEIN-style category & brand showcase using real catalog items
        $response->assertSee('Shop Cosmetics, Skincare &amp; Beauty Essentials', false);
        $response->assertSee(route('category.show', $skincare->slug), false);
        $response->assertSee(route('brand.show', $cerave->slug), false);
        $response->assertSee('CeraVe');
        $response->assertSee('Fenty Beauty');

        // 3. Promotions for sister sites (ihuriro + academy)
        $response->assertSee('https://ihuriro.divahousebeauty.com/', false);
        $response->assertSee('https://academy.divahousebeauty.com/', false);
        $response->assertSee('Ihuriro Salon &amp; Studio Booking', false);
        $response->assertSee('Diva House Beauty Academy', false);

        // 4. Merchandising sections populated
        $response->assertSee('New Arrivals');
        $response->assertSee('Limited-Time Deals');
        $response->assertSee('Customer Favorites');
        $response->assertSee('CeraVe Foaming Facial Cleanser');

        // 5. Clean SEO & no removed bloat
        $this->assertEquals(1, substr_count($html, '<h1'), 'Homepage must contain exactly one <h1> tag.');
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('<script type="application/ld+json">', false);
        $response->assertDontSee('bootstrap.min.css', false);
        $response->assertDontSee('Please select your preferred currency');
    }

    public function test_homepage_switches_to_two_row_category_grid_above_eight_tiles(): void
    {
        $names = ['Skincare', 'Makeup', 'Hair Care', 'Fragrances', 'Lash Care', 'Nail Studio', 'Body Oils', 'Serums', 'Tools & Brushes'];
        foreach ($names as $i => $catName) {
            $cat = Category::create(['name' => $catName]);
            Product::create([
                'name' => $catName . ' Essential ' . ($i + 1),
                'express_price' => 15000 + ($i * 1000),
                'shipping_type' => 'express_only',
                'stock' => 10,
                'category_id' => $cat->id,
                'images' => ['products/sample-' . $i . '.webp'],
            ]);
        }

        $res = $this->get(route('home'))->assertOk();
        $res->assertSee('grid-rows-2', false);
        $res->assertSee('Tools &amp; Brushes', false);
        $this->assertEquals(1, substr_count($res->getContent(), '<h1'));
    }
}
