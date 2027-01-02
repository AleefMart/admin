<?php

namespace Tests\Unit;

use App\Services\CustomerFeatureAccess;
use App\Services\CustomerFeaturePolicyResolver;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CustomerFeatureAccessTest extends TestCase
{
    public function test_enabled_feature_policy_is_returned_to_customer_service(): void
    {
        $resolver = Mockery::mock(CustomerFeaturePolicyResolver::class);
        $resolver->shouldReceive('resolve')->twice()->andReturn([
            'feature_key' => 'customer.wallet',
            'enabled' => true,
            'required' => false,
            'source' => 'customer_feature_policies',
        ]);
        $this->app->instance(CustomerFeaturePolicyResolver::class, $resolver);

        $request = Request::create('/customer/features', 'GET');
        $request->setUserResolver(fn () => (object) ['id' => 10]);

        $policy = app(CustomerFeatureAccess::class)->assertEnabled($request, 'customer.wallet');

        $this->assertTrue($policy['enabled']);
        $this->assertFalse($policy['required']);
    }

    public function test_disabled_feature_policy_blocks_customer_service(): void
    {
        $resolver = Mockery::mock(CustomerFeaturePolicyResolver::class);
        $resolver->shouldReceive('resolve')->once()->andReturn([
            'feature_key' => 'customer.wallet',
            'enabled' => false,
            'required' => false,
            'source' => 'customer_feature_policies',
        ]);
        $this->app->instance(CustomerFeaturePolicyResolver::class, $resolver);

        $request = Request::create('/customer/features', 'GET');
        $request->setUserResolver(fn () => (object) ['id' => 10]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(CustomerFeatureAccess::class)->assertEnabled($request, 'customer.wallet');
    }
}
