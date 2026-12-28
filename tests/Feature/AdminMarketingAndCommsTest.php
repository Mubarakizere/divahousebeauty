<?php

namespace Tests\Feature;

use App\Mail\NewsletterEmail;
use App\Models\Banner;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMarketingAndCommsTest extends TestCase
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

    private function createUsers(): array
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

        return [$admin, $customer];
    }

    public function test_non_admin_cannot_access_marketing_and_comms_routes(): void
    {
        [, $customer] = $this->createUsers();

        $this->actingAs($customer)->get(route('admin.coupons.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.banners.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.newsletter.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.newsletter.create'))->assertStatus(403);
    }

    public function test_coupons_crud_filters_toggle_and_bulk_actions(): void
    {
        [$admin, $customer] = $this->createUsers();

        // Create percentage coupon (with expires_at only, null starts_at)
        $this->actingAs($admin)->get(route('admin.coupons.create'))->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'diva20',
                'type' => 'percentage',
                'value' => 20,
                'min_order_amount' => 15000,
                'max_discount' => 10000,
                'usage_limit' => 50,
                'usage_limit_per_user' => 2,
                'starts_at' => null,
                'expires_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
                'is_active' => '1',
                'description' => 'VIP seasonal discount',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $diva20 = Coupon::where('code', 'DIVA20')->firstOrFail();
        $this->assertTrue($diva20->is_active);
        $this->assertEquals(20.0, (float) $diva20->value);

        // Create free_shipping coupon with null value
        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'freeship',
                'type' => 'free_shipping',
                'value' => null,
                'usage_limit_per_user' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $freeShip = Coupon::where('code', 'FREESHIP')->firstOrFail();
        $this->assertEquals('free_shipping', $freeShip->type);
        $this->assertEquals(0.0, (float) $freeShip->value);

        // Expired coupon for status filtering
        $expired = Coupon::create([
            'code' => 'OLD10',
            'type' => 'fixed',
            'value' => 5000,
            'usage_limit_per_user' => 1,
            'expires_at' => now()->subDays(2),
            'is_active' => true,
        ]);

        CouponUsage::create([
            'coupon_id' => $diva20->id,
            'user_id' => $customer->id,
            'discount_amount' => 4000,
        ]);

        // Consume create flash banner on unfiltered index, then test filters & view data
        $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk();

        // Index filters
        $this->actingAs($admin)
            ->get(route('admin.coupons.index', ['status' => 'active', 'type' => 'percentage']))
            ->assertOk()
            ->assertSee('DIVA20')
            ->assertDontSee('FREESHIP')
            ->assertDontSee('OLD10')
            ->assertViewHas('coupons', fn ($list) => $list->pluck('code')->all() === ['DIVA20']);

        $this->actingAs($admin)
            ->get(route('admin.coupons.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee('OLD10')
            ->assertDontSee('DIVA20');

        // Edit view shows recent redemption & updates is_active => false cleanly
        $this->actingAs($admin)
            ->get(route('admin.coupons.edit', $diva20))
            ->assertOk()
            ->assertSee('Aline Mukamana')
            ->assertSee('4,000 RWF');

        $this->actingAs($admin)
            ->put(route('admin.coupons.update', $diva20), [
                'code' => 'DIVA25',
                'type' => 'percentage',
                'value' => 25,
                'usage_limit_per_user' => 1,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $diva20->refresh();
        $this->assertEquals('DIVA25', $diva20->code);
        $this->assertFalse($diva20->is_active);

        // Toggle route re-activates
        $this->actingAs($admin)
            ->post(route('admin.coupons.toggle', $diva20))
            ->assertRedirect();
        $this->assertTrue($diva20->fresh()->is_active);

        // Bulk deactivate + delete
        $this->actingAs($admin)
            ->post(route('admin.coupons.bulk'), [
                'action' => 'deactivate',
                'ids' => [$diva20->id, $freeShip->id],
            ])
            ->assertRedirect();

        $this->assertFalse($diva20->fresh()->is_active);
        $this->assertFalse($freeShip->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.coupons.bulk'), [
                'action' => 'delete',
                'ids' => [$expired->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('coupons', ['id' => $expired->id]);

        // Single destroy
        $this->actingAs($admin)
            ->delete(route('admin.coupons.destroy', $freeShip))
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseMissing('coupons', ['id' => $freeShip->id]);
    }

    public function test_banners_crud_validation_filters_toggle_and_bulk_actions(): void
    {
        [$admin] = $this->createUsers();
        Storage::fake('public');

        $this->actingAs($admin)->get(route('admin.banners.create'))->assertOk();

        // Validation errors are surfaced properly (not swallowed by try/catch)
        $this->actingAs($admin)
            ->from(route('admin.banners.create'))
            ->post(route('admin.banners.store'), [
                'name' => '',
                'position' => 'hero_main',
                'target' => '_self',
            ])
            ->assertSessionHasErrors(['name', 'image']);

        // Store banner
        $img1 = UploadedFile::fake()->image('hero.png', 1200, 400);
        $this->actingAs($admin)
            ->post(route('admin.banners.store'), [
                'name' => 'Holiday Glow Hero',
                'title' => 'Luxe Skincare Drop',
                'subtitle' => 'Up to 25% off curated essentials',
                'position' => 'hero_main',
                'order' => 1,
                'image' => $img1,
                'link' => '/category/skincare',
                'link_text' => 'Shop Now',
                'target' => '_self',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $hero = Banner::where('name', 'Holiday Glow Hero')->firstOrFail();
        $firstPath = $hero->image;
        Storage::disk('public')->assertExists($firstPath);

        $scheduled = Banner::create([
            'name' => 'Spring Teaser',
            'position' => 'mid_page',
            'image' => 'banners/dummy.jpg',
            'start_date' => now()->addDays(5),
            'is_active' => true,
            'order' => 2,
            'target' => '_self',
        ]);

        // Index position and status filters
        $this->actingAs($admin)
            ->get(route('admin.banners.index', ['position' => 'hero_main', 'status' => 'live']))
            ->assertOk()
            ->assertSee('Holiday Glow Hero')
            ->assertDontSee('Spring Teaser');

        // Edit & replace image deletes old file and toggles is_active cleanly
        $this->actingAs($admin)->get(route('admin.banners.edit', $hero))->assertOk();

        $img2 = UploadedFile::fake()->image('hero2.png', 1200, 400);
        $this->actingAs($admin)
            ->put(route('admin.banners.update', $hero), [
                'name' => 'Holiday Glow Hero V2',
                'position' => 'hero_main',
                'order' => 0,
                'image' => $img2,
                'target' => '_blank',
                // is_active omitted => unchecked => false
            ])
            ->assertRedirect(route('admin.banners.index'));

        $hero->refresh();
        $this->assertEquals('Holiday Glow Hero V2', $hero->name);
        $this->assertFalse($hero->is_active);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($hero->image);

        // Toggle route
        $this->actingAs($admin)
            ->post(route('admin.banners.toggle', $hero))
            ->assertRedirect();
        $this->assertTrue($hero->fresh()->is_active);

        // Bulk pause & delete
        $this->actingAs($admin)
            ->post(route('admin.banners.bulk'), [
                'action' => 'deactivate',
                'ids' => [$hero->id],
            ])
            ->assertRedirect();
        $this->assertFalse($hero->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.banners.bulk'), [
                'action' => 'delete',
                'ids' => [$hero->id],
            ])
            ->assertRedirect();
        $this->assertDatabaseMissing('banners', ['id' => $hero->id]);
        Storage::disk('public')->assertMissing($hero->image);

        $this->actingAs($admin)
            ->delete(route('admin.banners.destroy', $scheduled))
            ->assertRedirect(route('admin.banners.index'));
        $this->assertDatabaseMissing('banners', ['id' => $scheduled->id]);
    }

    public function test_newsletter_subscribers_export_and_campaign_send(): void
    {
        [$admin] = $this->createUsers();
        Mail::fake();

        // Add subscribers
        $this->actingAs($admin)
            ->post(route('admin.newsletter.store'), ['email' => 'VIP@Example.com'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.newsletter.store'), ['email' => 'beauty@gmail.com'])
            ->assertRedirect();

        $vip = NewsletterSubscriber::where('email', 'vip@example.com')->firstOrFail();
        $beauty = NewsletterSubscriber::where('email', 'beauty@gmail.com')->firstOrFail();

        // Index + search
        $this->actingAs($admin)
            ->get(route('admin.newsletter.index', ['search' => 'gmail']))
            ->assertOk()
            ->assertSee('beauty@gmail.com')
            ->assertDontSee('vip@example.com');

        // Export CSV
        $csvRes = $this->actingAs($admin)->get(route('admin.newsletter.export'))->assertOk();
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString('vip@example.com', $csvBody);
        $this->assertStringContainsString('beauty@gmail.com', $csvBody);

        // Composer screen
        $this->actingAs($admin)
            ->get(route('admin.newsletter.create'))
            ->assertOk()
            ->assertSee('2 recipient(s)')
            ->assertSee('LIVE EMAIL PREVIEW');

        // Test send mode
        $this->actingAs($admin)
            ->post(route('admin.newsletter.send'), [
                'mode' => 'test',
                'test_email' => 'preview@divahouse.test',
                'subject' => 'Weekend Glow Drop',
                'body' => 'Enjoy 15% off with DIVA15.',
            ])
            ->assertRedirect();

        Mail::assertSent(NewsletterEmail::class, 1);
        Mail::assertSent(NewsletterEmail::class, fn (NewsletterEmail $mail) => $mail->hasTo('preview@divahouse.test'));

        // Broadcast to all subscribers
        Mail::fake();
        $this->actingAs($admin)
            ->post(route('admin.newsletter.send'), [
                'mode' => 'all',
                'subject' => 'Weekend Glow Drop',
                'body' => 'Enjoy 15% off with DIVA15.',
            ])
            ->assertRedirect(route('admin.newsletter.index'));

        Mail::assertSent(NewsletterEmail::class, 2);

        // Bulk delete & single destroy
        $this->actingAs($admin)
            ->post(route('admin.newsletter.bulk'), [
                'action' => 'delete',
                'ids' => [$vip->id],
            ])
            ->assertRedirect();
        $this->assertDatabaseMissing('newsletter_subscribers', ['id' => $vip->id]);

        $this->actingAs($admin)
            ->delete(route('admin.newsletter.destroy', $beauty->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('newsletter_subscribers', ['id' => $beauty->id]);
    }

    public function test_coupons_index_recovers_when_coupon_usages_lacks_coupon_id(): void
    {
        [$admin] = $this->createUsers();

        // Simulate legacy un-migrated coupon_usages table (only id + timestamps)
        DB::statement('DROP TABLE IF EXISTS coupon_usages');
        DB::statement('CREATE TABLE coupon_usages (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at DATETIME, updated_at DATETIME)');

        $ref = new \ReflectionProperty(Coupon::class, 'schemaEnsured');
        $ref->setAccessible(true);
        $ref->setValue(null, false);

        Coupon::create([
            'code' => 'LEGACY10',
            'type' => 'percentage',
            'value' => 10,
            'usage_limit_per_user' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('LEGACY10');

        $this->assertTrue(Coupon::hasUsageTracking());
    }
}
