<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\CustomerReferralController;
use App\Http\Controllers\Api\V1\CustomerRewardController;
use App\Services\CustomerReferralAttributionService;
use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerReferralRewardApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('customer_feature_policies');
        Schema::dropIfExists('am_referral_attributions');
        Schema::dropIfExists('am_reward_ledger_entries');

        Schema::create('am_referral_attributions', function (Blueprint $table): void {
            $table->id();
            $table->string('referral_code', 80);
            $table->string('referrer_type', 32);
            $table->unsignedBigInteger('referrer_id');
            $table->string('invitee_type', 32)->nullable();
            $table->unsignedBigInteger('invitee_id')->nullable();
            $table->string('channel', 32)->default('invite');
            $table->string('status', 24)->default('pending');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->char('country_code', 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('source_key', 160)->unique();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('qualified_at')->nullable();
            $table->json('attribution_snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('am_reward_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('reward_key', 64);
            $table->string('beneficiary_type', 32);
            $table->unsignedBigInteger('beneficiary_id');
            $table->string('asset_type', 32);
            $table->string('asset_code', 64);
            $table->decimal('amount', 20, 4)->default(0);
            $table->decimal('points', 24, 4)->default(0);
            $table->char('currency_code', 3)->nullable();
            $table->timestamp('source_completed_at')->nullable();
            $table->timestamp('fully_paid_at')->nullable();
            $table->timestamp('eligible_at')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamp('released_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('customer_feature_policies');
        Schema::dropIfExists('am_referral_attributions');
        Schema::dropIfExists('am_reward_ledger_entries');
        parent::tearDown();
    }

    public function test_registration_attribution_is_created_once_and_blocks_self_referral(): void
    {
        $service = app(CustomerReferralAttributionService::class);

        $this->assertTrue($service->recordRegistration(10, 101, 'OWNCODE'));
        $this->assertFalse($service->recordRegistration(10, 101, 'OWNCODE'));
        $this->assertFalse($service->recordRegistration(10, 10, 'OWNCODE'));

        $row = DB::table('am_referral_attributions')->where('source_key', 'customer-registration:101')->first();
        $this->assertNotNull($row);
        $this->assertSame(10, (int) $row->referrer_id);
        $this->assertSame(101, (int) $row->invitee_id);
        $this->assertSame('registered', $row->status);
    }

    public function test_real_signup_endpoint_records_direct_referral_attribution(): void
    {
        $referrer = User::factory()->create([
            'status' => 1,
            'ref_code' => 'E2E123',
        ]);

        BusinessSetting::updateOrCreate(
            ['key' => 'ref_earning_status'],
            ['value' => '1']
        );

        // CI strips application data from the SQL baseline, so recreate a
        // minimal legacy Passport personal-access client using the production
        // BIGINT schema. Passport v13's repository generates UUID IDs, which
        // are incompatible with this existing AleefMart oauth_clients table.
        $passportClientId = DB::table('oauth_clients')->insertGetId([
            'user_id' => null,
            'name' => 'AleefShop referral E2E test',
            'secret' => bin2hex(random_bytes(20)),
            'provider' => null,
            'redirect' => 'http://localhost',
            'personal_access_client' => 1,
            'password_client' => 0,
            'revoked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('oauth_personal_access_clients')->insert([
            'client_id' => $passportClientId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Exercise the real signup reward side effect with the legacy
        // application configuration expected by CoinService. CI's schema-only
        // bootstrap removes SQL seed rows, so restore only the signup fixtures.
        DB::table('coin_setups')->insert([
            'action' => 'signup',
            'value' => 100,
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        BusinessSetting::updateOrCreate(
            ['key' => 'loyalty_point_status'],
            ['value' => '1']
        );
        BusinessSetting::updateOrCreate(
            ['key' => 'daily_coin_limit'],
            ['value' => '0']
        );

        $response = $this->postJson('/api/v1/auth/sign-up', [
            'name' => 'Referral Invitee',
            'email' => 'referral-invitee-e2e@example.test',
            'phone' => '8801700000199',
            'password' => 'AleefShop-Test-Password-2027',
            'ref_code' => 'E2E123',
        ]);

        if (! $response->isOk()) {
            $logPath = storage_path('logs/laravel.log');
            $logTail = is_file($logPath) ? substr((string) file_get_contents($logPath), -12000) : 'No Laravel log file was created.';
            fwrite(STDERR, "\\nSIGNUP E2E RESPONSE: " . $response->getContent() . "\\nSIGNUP E2E LOG TAIL: " . $logTail . "\\n");
        }
        $response->assertOk();

        $invitee = User::query()->where('email', 'referral-invitee-e2e@example.test')->firstOrFail();
        $this->assertSame((int) $referrer->id, (int) $invitee->ref_by);

        $attribution = DB::table('am_referral_attributions')
            ->where('source_key', 'customer-registration:' . $invitee->id)
            ->first();

        $this->assertNotNull($attribution, 'The real signup endpoint must create direct referral attribution.');
        $this->assertSame('E2E123', $attribution->referral_code);
        $this->assertSame((int) $referrer->id, (int) $attribution->referrer_id);
        $this->assertSame((int) $invitee->id, (int) $attribution->invitee_id);
        $this->assertSame('registered', $attribution->status);
    }

    public function test_one_invitation_code_can_register_multiple_distinct_invitees(): void
    {
        $service = app(CustomerReferralAttributionService::class);

        $this->assertTrue($service->recordRegistration(10, 101, 'OWNCODE'));
        $this->assertTrue($service->recordRegistration(10, 102, 'OWNCODE'));

        $this->assertSame(2, DB::table('am_referral_attributions')
            ->where('referrer_id', 10)->where('referral_code', 'OWNCODE')->count());
    }

    public function test_referral_api_returns_only_authenticated_referrers_invitees(): void
    {
        DB::table('am_referral_attributions')->insert([
            $this->inviteRow('owner-invite', 10, 101),
            $this->inviteRow('other-invite', 20, 202),
        ]);

        $response = app(CustomerReferralController::class)->index($this->requestForUser(10, 'OWNCODE'));
        $data = $response->getData(true);

        $this->assertSame('OWNCODE', $data['referral_code']);
        $this->assertSame(1, $data['summary']['total']);
        $this->assertSame(101, (int) $data['invites']['data'][0]['invitee_id']);
        $this->assertNotSame(202, (int) $data['invites']['data'][0]['invitee_id']);
    }

    public function test_rewards_api_isolated_by_beneficiary_type_and_id(): void
    {
        DB::table('am_reward_ledger_entries')->insert([
            $this->rewardRow(10, 'customer', 100, 'CUSTOMER-OWN'),
            $this->rewardRow(20, 'customer', 200, 'CUSTOMER-OTHER'),
            $this->rewardRow(10, 'vendor', 300, 'VENDOR-SAME-ID'),
        ]);

        $response = app(CustomerRewardController::class)->index($this->requestForUser(10));
        $data = $response->getData(true);

        $this->assertCount(1, $data['entries']['data']);
        $this->assertSame('CUSTOMER-OWN', $data['entries']['data'][0]['reward_key']);
    }

    public function test_rewards_api_rejects_disabled_feature_policy(): void
    {
        $this->createPolicyTable();
        DB::table('customer_feature_policies')->insert([
            'feature_key' => 'customer.rewards', 'scope_type' => 'user', 'scope_id' => 10,
            'is_enabled' => false, 'is_required' => false, 'version' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(CustomerRewardController::class)->index($this->requestForUser(10));
            $this->fail('Disabled rewards feature must be forbidden.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_mandatory_kyc_blocks_customer_feature_until_verified(): void
    {
        $this->createPolicyTable();
        if (! Schema::hasTable('customer_kyc_profiles')) {
            Schema::create('customer_kyc_profiles', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('status');
                $table->unsignedBigInteger('home_country_id')->nullable();
            });
        }
        DB::table('customer_feature_policies')->insert([
            'feature_key' => 'customer.kyc', 'scope_type' => 'global', 'scope_id' => 0,
            'is_enabled' => true, 'is_required' => true, 'version' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(CustomerReferralController::class)->index($this->requestForUser(10, 'OWNCODE'));
            $this->fail('Mandatory KYC must block unverified customers.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        // This controller-level test uses a synthetic request user. Disable
        // FK checks only for this isolated fixture and provide every required
        // non-null column from the production KYC schema.
        Schema::withoutForeignKeyConstraints(function (): void {
            DB::table('customer_kyc_profiles')->insert([
                'user_id' => 10,
                'current_country_id' => 1,
                'current_address' => 'Test current address',
                'home_country_id' => 1,
                'permanent_address' => 'Test permanent address',
                'status' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
        $response = app(CustomerReferralController::class)->index($this->requestForUser(10, 'OWNCODE'));
        $this->assertSame(200, $response->getStatusCode());
    }

    private function createPolicyTable(): void
    {
        if (Schema::hasTable('customer_feature_policies')) return;
        Schema::create('customer_feature_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('feature_key');
            $table->string('scope_type');
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('rank_key')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_required')->default(false);
            $table->json('configuration')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_referral_api_rejects_disabled_feature_policy(): void
    {
        $this->createPolicyTable();
        DB::table('customer_feature_policies')->insert([
            'feature_key' => 'customer.referrals', 'scope_type' => 'user', 'scope_id' => 10,
            'is_enabled' => false, 'is_required' => false, 'version' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(CustomerReferralController::class)->index($this->requestForUser(10, 'OWNCODE'));
            $this->fail('Disabled referral feature must be forbidden.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function requestForUser(int $id, ?string $code = null): Request
    {
        $user = (object) ['id' => $id, 'ref_code' => $code, 'country_code' => null, 'zone_id' => null];
        $request = Request::create('/api/v1/customer/test', 'GET');
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    private function inviteRow(string $source, int $referrer, int $invitee): array
    {
        return [
            'referral_code' => 'CODE-' . $referrer, 'referrer_type' => 'customer',
            'referrer_id' => $referrer, 'invitee_type' => 'customer', 'invitee_id' => $invitee,
            'channel' => 'invite', 'status' => 'registered', 'source_key' => $source,
            'registered_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function rewardRow(int $beneficiaryId, string $type, int $id, string $key): array
    {
        return [
            'source_type' => 'test', 'source_id' => $id, 'reward_key' => $key,
            'beneficiary_type' => $type, 'beneficiary_id' => $beneficiaryId,
            'asset_type' => 'points', 'asset_code' => 'LOYALTY', 'amount' => 0,
            'points' => 10, 'status' => 'released', 'created_at' => now(), 'updated_at' => now(),
        ];
    }
}
