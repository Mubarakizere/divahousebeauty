<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletWithdrawal;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminWithdrawTest extends TestCase
{
    use RefreshDatabase;

    private const COMPANY_ACCESS_KEY = 'comp_acc_test_123';
    private const COMPANY_SECRET_KEY = 'comp_sec_test_very_strong_secret_key_for_hs256_jwt_signing';
    private const APP_ACCESS_KEY     = 'app_acc_test_999';
    private const APP_SECRET_KEY     = 'app_sec_test_different_secret_key_should_not_verify_withdraw';

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.weflexfy.api_url', 'https://api.weflexfy.com');
        config()->set('services.weflexfy.access_key', self::APP_ACCESS_KEY);
        config()->set('services.weflexfy.secret_key', self::APP_SECRET_KEY);
        config()->set('services.weflexfy.company_access_key', self::COMPANY_ACCESS_KEY);
        config()->set('services.weflexfy.company_secret_key', self::COMPANY_SECRET_KEY);
    }

    private function createUsers(): array
    {
        $admin = User::create([
            'name' => 'Finance Admin',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Regular Customer',
            'email' => 'customer@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        return [$admin, $customer];
    }

    public function test_non_admin_cannot_access_withdraw_endpoints(): void
    {
        [, $customer] = $this->createUsers();

        $this->actingAs($customer)->get(route('admin.withdraw.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.withdraw.balance'))->assertStatus(403);
        $this->actingAs($customer)->post(route('admin.withdraw.store'), [])->assertStatus(403);
    }

    public function test_withdraw_dashboard_fetches_live_company_wallet_balance_and_fee(): void
    {
        [$admin] = $this->createUsers();

        Http::fake([
            'https://api.weflexfy.com/api/v1/vendor/wallet/balance' => Http::response([
                'currency' => 'RWF',
                'balance' => 25000,
                'disbursementFeeAmount' => 100,
            ], 200),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.withdraw.index'))
            ->assertOk()
            ->assertSee('25,000')
            ->assertSee('100')
            ->assertSee('Company Wallet')
            ->assertDontSee('WEFLEXFY_COMPANY_ACCESS_KEY')
            ->assertDontSee('WEFLEXFY_COMPANY_SECRET_KEY')
            ->assertDontSee('Company Integration Checklist');

        $this->actingAs($admin)
            ->getJson(route('admin.withdraw.balance'))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'currency' => 'RWF',
                'balance' => 25000,
                'disbursementFeeAmount' => 100,
            ]);

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->url() === 'https://api.weflexfy.com/api/v1/vendor/wallet/balance'
                && $req->header('access_key')[0] === self::COMPANY_ACCESS_KEY;
        });
    }

    public function test_client_validation_rejects_bad_amounts_and_operator_mismatches(): void
    {
        [$admin] = $this->createUsers();
        Http::fake();

        // Amount under 500
        $this->actingAs($admin)
            ->from(route('admin.withdraw.index'))
            ->post(route('admin.withdraw.store'), [
                'destination_provider' => 'MTN',
                'phone_number' => '0781234567',
                'amount' => 450,
                'expected_fee_amount' => 100,
            ])
            ->assertSessionHasErrors('amount');

        // Wrong prefix for MTN (Airtel prefix 072)
        $this->actingAs($admin)
            ->from(route('admin.withdraw.index'))
            ->post(route('admin.withdraw.store'), [
                'destination_provider' => 'MTN',
                'phone_number' => '0721234567',
                'amount' => 5000,
                'expected_fee_amount' => 100,
            ])
            ->assertSessionHasErrors('phone_number');

        Http::assertNothingSent();
    }

    public function test_bank_withdrawal_preserves_leading_zeros_and_zero_fee_is_sent(): void
    {
        [$admin] = $this->createUsers();

        Http::fake([
            'https://api.weflexfy.com/api/v1/vendor/wallet/withdraw' => Http::response([
                'disbursementId' => 777,
                'disbursementRef' => 'WD-BANK-777',
                'status' => 'PENDING',
            ], 201),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.withdraw.store'), [
                'destination_provider' => 'BK',
                'phone_number' => '0012345678',
                'amount' => 5000,
                'expected_fee_amount' => 0,
                'note' => 'Supplier settlement',
            ])
            ->assertRedirect(route('admin.withdraw.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wallet_withdrawals', [
            'destination_provider' => 'BK',
            'phone_number' => '0012345678',
            'amount' => 5000,
            'expected_fee_amount' => 0,
            'disbursement_ref' => 'WD-BANK-777',
            'status' => 'PENDING',
        ]);

        Http::assertSent(function (HttpClientRequest $req) {
            $data = $req->data();
            return $req->header('access_key')[0] === self::COMPANY_ACCESS_KEY
                && $data['destinationProvider'] === 'BK'
                && $data['phoneNumber'] === '0012345678'
                && $data['amount'] === 5000
                && array_key_exists('expectedFeeAmount', $data)
                && $data['expectedFeeAmount'] === 0
                && !empty($data['requestId']);
        });
    }

    public function test_503_temporary_failure_supports_idempotent_retry_with_same_request_id(): void
    {
        [$admin] = $this->createUsers();

        Http::fake([
            'https://api.weflexfy.com/api/v1/vendor/wallet/withdraw' => Http::sequence()
                ->push(['message' => 'Temporary lookup failure'], 503)
                ->push([
                    'disbursementId' => 123,
                    'disbursementRef' => 'WD-RETRY-123',
                    'status' => 'PENDING',
                ], 201),
        ]);

        // Initial attempt hits 503
        $this->actingAs($admin)
            ->post(route('admin.withdraw.store'), [
                'destination_provider' => 'MTN',
                'phone_number' => '0781234567',
                'amount' => 5000,
                'expected_fee_amount' => 100,
            ])
            ->assertRedirect(route('admin.withdraw.index'))
            ->assertSessionHas('warning');

        $withdrawal = WalletWithdrawal::firstOrFail();
        $this->assertEquals('NEEDS_RETRY', $withdrawal->status);
        $firstRequestId = $withdrawal->request_id;

        // Retry with the exact same persisted record & requestId
        $this->actingAs($admin)
            ->post(route('admin.withdraw.retry', $withdrawal))
            ->assertRedirect(route('admin.withdraw.index'))
            ->assertSessionHas('success');

        $withdrawal->refresh();
        $this->assertEquals('PENDING', $withdrawal->status);
        $this->assertEquals('WD-RETRY-123', $withdrawal->disbursement_ref);

        $recorded = Http::recorded();
        $this->assertCount(2, $recorded);
        $this->assertEquals($firstRequestId, $recorded[0][0]->data()['requestId']);
        $this->assertEquals($firstRequestId, $recorded[1][0]->data()['requestId']);
    }

    public function test_withdrawal_webhook_enforces_strict_hs256_verification_and_idempotency(): void
    {
        $withdrawal = WalletWithdrawal::create([
            'request_id' => '7e0ff13c-a503-49c4-916d-4a7ee0a2f975',
            'disbursement_id' => 123,
            'disbursement_ref' => 'WD-LIVE-001',
            'amount' => 5000,
            'expected_fee_amount' => 100,
            'total_deducted' => 5100,
            'destination_provider' => 'MTN',
            'phone_number' => '0781234567',
            'status' => 'PENDING',
        ]);

        // 1. Reject JWT signed with wrong (app) secret
        $wrongSecretJwt = JWT::encode([
            'disbursementRef' => 'WD-LIVE-001',
            'status' => 'SUCCESS',
            'iat' => time(),
            'exp' => time() + 3600,
        ], self::APP_SECRET_KEY, 'HS256');

        $this->postJson(route('webhooks.weflexfy.withdrawal'), [
            'requestType' => 'withdrawal',
            'token' => $wrongSecretJwt,
        ])->assertStatus(400);

        $this->assertEquals('PENDING', $withdrawal->fresh()->status);

        // 2. Reject expired JWT even if signed with company secret
        $expiredJwt = JWT::encode([
            'disbursementRef' => 'WD-LIVE-001',
            'status' => 'SUCCESS',
            'iat' => time() - 7200,
            'exp' => time() - 3600,
        ], self::COMPANY_SECRET_KEY, 'HS256');

        $this->postJson(route('webhooks.weflexfy'), [
            'requestType' => 'withdrawal',
            'token' => $expiredJwt,
        ])->assertStatus(400);

        // 3. Accept valid company HS256 JWT on /webhooks/weflexfy
        $validJwt = JWT::encode([
            'disbursementRef' => 'WD-LIVE-001',
            'status' => 'SUCCESS',
            'iat' => time(),
            'exp' => time() + 3600,
        ], self::COMPANY_SECRET_KEY, 'HS256');

        $this->postJson(route('webhooks.weflexfy'), [
            'requestType' => 'withdrawal',
            'token' => $validJwt,
        ])->assertOk();

        $withdrawal->refresh();
        $this->assertEquals('SUCCESS', $withdrawal->status);
        $this->assertNotNull($withdrawal->settled_at);

        // 4. Duplicate / replay webhook cannot overwrite final outcome
        $replayJwt = JWT::encode([
            'disbursementRef' => 'WD-LIVE-001',
            'status' => 'FAILED',
            'iat' => time(),
            'exp' => time() + 3600,
        ], self::COMPANY_SECRET_KEY, 'HS256');

        $this->postJson(route('webhooks.weflexfy.withdrawal'), [
            'requestType' => 'withdrawal',
            'token' => $replayJwt,
        ])->assertOk();

        $this->assertEquals('SUCCESS', $withdrawal->fresh()->status);
    }
}
