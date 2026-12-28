<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminUsersAndReviewsTest extends TestCase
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

    private function seedUsersAndReviews(): array
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $buyer = User::create([
            'name' => 'Nadine Buyer',
            'email' => 'nadine@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'google_id' => 'google-oauth-123',
        ]);

        $spamUser = User::create([
            'name' => 'Spam ZeroOrders',
            'email' => 'spam@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        $category = Category::create(['name' => 'Haircare']);
        $product = Product::create([
            'name' => 'Argan Repair Oil',
            'express_price' => 18000,
            'standard_price' => 15000,
            'shipping_type' => 'both',
            'stock' => 12,
            'category_id' => $category->id,
        ]);

        Order::create([
            'user_id' => $buyer->id,
            'customer_name' => $buyer->name,
            'customer_email' => $buyer->email,
            'total' => 30000,
            'status' => 'confirmed',
            'is_paid' => true,
        ]);

        $pendingReview = Review::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'rating' => 5,
            'title' => 'Love this oil',
            'review' => 'Made my hair super soft.',
            'verified_purchase' => true,
            'status' => 'pending',
        ]);

        $approvedReview = Review::create([
            'user_id' => $spamUser->id,
            'product_id' => $product->id,
            'rating' => 2,
            'title' => 'Okay',
            'review' => 'Bottle was small.',
            'verified_purchase' => false,
            'status' => 'approved',
        ]);

        return compact('admin', 'buyer', 'spamUser', 'product', 'pendingReview', 'approvedReview');
    }

    public function test_non_admin_is_blocked_from_users_and_reviews_admin_routes(): void
    {
        $data = $this->seedUsersAndReviews();

        $this->actingAs($data['buyer'])->get('/admin/users')->assertStatus(403);
        $this->actingAs($data['buyer'])->get('/admin/users/' . $data['buyer']->id)->assertStatus(403);
        $this->actingAs($data['buyer'])->get('/admin/users/export')->assertStatus(403);
        $this->actingAs($data['buyer'])->post('/admin/users/bulk', [])->assertStatus(403);
        $this->actingAs($data['buyer'])->get('/admin/reviews')->assertStatus(403);
        $this->actingAs($data['buyer'])->post('/admin/reviews/bulk', [])->assertStatus(403);
    }

    public function test_users_index_segments_search_show_crud_export_and_bulk_delete(): void
    {
        $data = $this->seedUsersAndReviews();

        // Index & segments
        $this->actingAs($data['admin'])
            ->get('/admin/users')
            ->assertStatus(200)
            ->assertSee('Nadine Buyer')
            ->assertSee('Spam ZeroOrders');

        $this->actingAs($data['admin'])
            ->get('/admin/users?filter=no_orders')
            ->assertStatus(200)
            ->assertSee('Spam ZeroOrders')
            ->assertDontSee('Nadine Buyer');

        $this->actingAs($data['admin'])
            ->get('/admin/users?filter=buyers')
            ->assertStatus(200)
            ->assertSee('Nadine Buyer')
            ->assertDontSee('Spam ZeroOrders');

        $this->actingAs($data['admin'])
            ->get('/admin/users?filter=google')
            ->assertStatus(200)
            ->assertSee('Nadine Buyer')
            ->assertDontSee('Spam ZeroOrders');

        $this->actingAs($data['admin'])
            ->get('/admin/users?search=nadine@example.com')
            ->assertStatus(200)
            ->assertSee('Nadine Buyer')
            ->assertDontSee('Spam ZeroOrders');

        // 360 Profile page
        $this->actingAs($data['admin'])
            ->get('/admin/users/' . $data['buyer']->id)
            ->assertStatus(200)
            ->assertSee('Lifetime Spend')
            ->assertSee('30,000')
            ->assertSee('Argan Repair Oil');

        // Create & Update user
        $this->actingAs($data['admin'])->get('/admin/users/create')->assertStatus(200);
        $this->actingAs($data['admin'])
            ->post('/admin/users', [
                'name' => 'New Staff',
                'email' => 'staff@divahouse.test',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
                'role' => 'customer',
            ])
            ->assertRedirect('/admin/users');

        $newStaff = User::where('email', 'staff@divahouse.test')->firstOrFail();

        $this->actingAs($data['admin'])
            ->put('/admin/users/' . $newStaff->id, [
                'name' => 'Updated Staff',
                'email' => 'staff@divahouse.test',
                'role' => 'admin',
            ])
            ->assertRedirect('/admin/users');

        $this->assertEquals('admin', $newStaff->fresh()->role);

        // Self-demotion & self-delete protections
        $this->actingAs($data['admin'])
            ->put('/admin/users/' . $data['admin']->id, [
                'name' => 'Admin Boss',
                'email' => 'admin@divahouse.test',
                'role' => 'customer',
            ])
            ->assertRedirect();
        $this->assertEquals('admin', $data['admin']->fresh()->role);

        // Export CSV
        $csvRes = $this->actingAs($data['admin'])->get('/admin/users/export');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        // Bulk delete protects admins & self, deletes customers
        $this->actingAs($data['admin'])
            ->post('/admin/users/bulk', [
                'user_ids' => [$data['admin']->id, $newStaff->id, $data['spamUser']->id],
                'action' => 'delete',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $data['admin']->id]);
        $this->assertDatabaseHas('users', ['id' => $newStaff->id]);
        $this->assertDatabaseMissing('users', ['id' => $data['spamUser']->id]);
    }

    public function test_reviews_index_filters_moderation_and_bulk_actions(): void
    {
        $data = $this->seedUsersAndReviews();

        // Filter tabs & rating & verified & search
        $this->actingAs($data['admin'])
            ->get('/admin/reviews?status=pending')
            ->assertStatus(200)
            ->assertSee('Love this oil')
            ->assertDontSee('Bottle was small.');

        $this->actingAs($data['admin'])
            ->get('/admin/reviews?verified=1&rating=5')
            ->assertStatus(200)
            ->assertSee('Love this oil')
            ->assertDontSee('Bottle was small.');

        $this->actingAs($data['admin'])
            ->get('/admin/reviews?search=soft')
            ->assertStatus(200)
            ->assertSee('Love this oil')
            ->assertDontSee('Bottle was small.');

        // Approve & Reject single review
        $this->actingAs($data['admin'])
            ->post('/admin/reviews/' . $data['pendingReview']->id . '/approve')
            ->assertRedirect();
        $this->assertEquals('approved', $data['pendingReview']->fresh()->status);

        $this->actingAs($data['admin'])
            ->post('/admin/reviews/' . $data['approvedReview']->id . '/reject')
            ->assertRedirect();
        $this->assertEquals('rejected', $data['approvedReview']->fresh()->status);

        // Bulk approve & delete
        $this->actingAs($data['admin'])
            ->post('/admin/reviews/bulk', [
                'review_ids' => [$data['approvedReview']->id],
                'action' => 'approve',
            ])
            ->assertRedirect();
        $this->assertEquals('approved', $data['approvedReview']->fresh()->status);

        $this->actingAs($data['admin'])
            ->post('/admin/reviews/bulk', [
                'review_ids' => [$data['approvedReview']->id],
                'action' => 'delete',
            ])
            ->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $data['approvedReview']->id]);
    }
}
