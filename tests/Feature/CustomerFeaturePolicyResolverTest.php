<?php

namespace Tests\Feature;

use App\Services\CustomerFeaturePolicyResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerFeaturePolicyResolverTest extends TestCase
{
    private string $featureKey = 'tests.customer.policy';

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('customer_feature_policies')) {
            Schema::create('customer_feature_policies', function (Blueprint $table) {
                $table->id();
                $table->string('feature_key', 140);
                $table->string('scope_type', 16);
                $table->unsignedBigInteger('scope_id')->default(0);
                $table->string('rank_key', 80)->nullable();
                $table->boolean('is_enabled')->default(true);
                $table->boolean('is_required')->default(false);
                $table->json('configuration')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->string('change_reason', 1000)->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamps();
            });
        }

        DB::table('customer_feature_policies')->where('feature_key', $this->featureKey)->delete();
    }

    protected function tearDown(): void
    {
        if (Schema::hasTable('customer_feature_policies')) {
            DB::table('customer_feature_policies')->where('feature_key', $this->featureKey)->delete();
        }
        parent::tearDown();
    }

    private function policy(string $scope, int $scopeId, bool $enabled, bool $required = false, ?string $rankKey = null, ?string $effectiveAt = null, int $version = 1): void
    {
        DB::table('customer_feature_policies')->insert([
            'feature_key' => $this->featureKey,
            'scope_type' => $scope,
            'scope_id' => $scopeId,
            'rank_key' => $rankKey,
            'is_enabled' => $enabled,
            'is_required' => $required,
            'configuration' => null,
            'version' => $version,
            'change_reason' => 'Automated policy resolver test',
            'effective_at' => $effectiveAt ?? now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_user_policy_overrides_rank_country_and_global(): void
    {
        $this->policy('global', 0, true);
        $this->policy('country', 44, false);
        $this->policy('rank', 2, true, true, 'silver');
        $this->policy('user', 99, false, true);

        $result = app(CustomerFeaturePolicyResolver::class)->resolve(
            $this->featureKey, (object) ['id' => 99], 44, 'silver'
        );

        $this->assertFalse($result['enabled']);
        $this->assertTrue($result['required']);
        $this->assertSame('user', $result['scope_type']);
    }

    public function test_rank_policy_overrides_country_and_global(): void
    {
        $this->policy('global', 0, true);
        $this->policy('country', 44, false);
        $this->policy('rank', 2, true, true, 'silver');

        $result = app(CustomerFeaturePolicyResolver::class)->resolve(
            $this->featureKey, (object) ['id' => 99], 44, 'silver'
        );

        $this->assertTrue($result['enabled']);
        $this->assertTrue($result['required']);
        $this->assertSame('rank', $result['scope_type']);
    }

    public function test_country_policy_overrides_global(): void
    {
        $this->policy('global', 0, true);
        $this->policy('country', 44, false, true);

        $result = app(CustomerFeaturePolicyResolver::class)->resolve(
            $this->featureKey, (object) ['id' => 99], 44, null
        );

        $this->assertFalse($result['enabled']);
        $this->assertTrue($result['required']);
        $this->assertSame('country', $result['scope_type']);
    }

    public function test_future_policy_does_not_override_current_policy(): void
    {
        $this->policy('global', 0, true);
        $this->policy('global', 0, false, true, null, now()->addDay()->toDateTimeString(), 2);

        $result = app(CustomerFeaturePolicyResolver::class)->resolve(
            $this->featureKey, (object) ['id' => 99], null, null
        );

        $this->assertTrue($result['enabled']);
        $this->assertFalse($result['required']);
    }

    public function test_missing_policy_defaults_to_enabled_and_optional(): void
    {
        $result = app(CustomerFeaturePolicyResolver::class)->resolve(
            $this->featureKey, (object) ['id' => 99], null, null
        );

        $this->assertTrue($result['enabled']);
        $this->assertFalse($result['required']);
        $this->assertSame('system_default', $result['source']);
    }
}
