<?php

namespace Tests\Unit;

use App\Services\CustomerFeaturePolicyResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerFeaturePolicyResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('customer_feature_policies');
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

    protected function tearDown(): void
    {
        Schema::dropIfExists('customer_feature_policies');
        parent::tearDown();
    }

    public function test_missing_policy_defaults_to_enabled_and_optional(): void
    {
        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            'customer.kyc', (object) ['id' => 21], null, null
        );

        $this->assertTrue($policy['enabled']);
        $this->assertFalse($policy['required']);
        $this->assertSame('system_default', $policy['source']);
    }

    public function test_user_policy_overrides_rank_country_and_global(): void
    {
        $this->insertPolicy('global', 0, null, true, false, null, 'customer.wallet');
        $this->insertPolicy('country', 44, null, true, false, null, 'customer.wallet');
        $this->insertPolicy('rank', 0, 'silver', true, false, null, 'customer.wallet');
        $this->insertPolicy('user', 21, null, false, true, null, 'customer.wallet');

        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            'customer.wallet', (object) ['id' => 21], 44, 'silver'
        );

        $this->assertFalse($policy['enabled']);
        $this->assertTrue($policy['required']);
        $this->assertSame('user', $policy['scope_type']);
    }

    public function test_rank_policy_overrides_country_and_global(): void
    {
        $this->insertPolicy('global', 0, null, true, false, null, 'customer.points');
        $this->insertPolicy('country', 44, null, true, false, null, 'customer.points');
        $this->insertPolicy('rank', 0, 'gold', false, true, null, 'customer.points');

        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            'customer.points', (object) ['id' => 21], 44, 'gold'
        );

        $this->assertFalse($policy['enabled']);
        $this->assertTrue($policy['required']);
        $this->assertSame('rank', $policy['scope_type']);
    }

    public function test_country_policy_overrides_global_default(): void
    {
        $this->insertPolicy('global', 0, null, true, false, null, 'customer.addresses');
        $this->insertPolicy('country', 44, null, false, true, null, 'customer.addresses');

        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            'customer.addresses', (object) ['id' => 21], 44, null
        );

        $this->assertFalse($policy['enabled']);
        $this->assertTrue($policy['required']);
        $this->assertSame('country', $policy['scope_type']);
    }

    public function test_future_policy_is_not_effective_yet(): void
    {
        $this->insertPolicy('global', 0, null, false, true, now()->addDay(), 'customer.affiliate');

        $policy = app(CustomerFeaturePolicyResolver::class)->resolve(
            'customer.affiliate', (object) ['id' => 21], null, null
        );

        $this->assertTrue($policy['enabled']);
        $this->assertFalse($policy['required']);
        $this->assertSame('system_default', $policy['source']);
    }

    private function insertPolicy(
        string $scope,
        int $scopeId,
        ?string $rankKey,
        bool $enabled,
        bool $required,
        $effectiveAt = null,
        string $featureKey = 'customer.kyc'
    ): void {
        DB::table('customer_feature_policies')->insert([
            'feature_key' => $featureKey,
            'scope_type' => $scope,
            'scope_id' => $scopeId,
            'rank_key' => $rankKey,
            'is_enabled' => $enabled,
            'is_required' => $required,
            'version' => 1,
            'effective_at' => $effectiveAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
