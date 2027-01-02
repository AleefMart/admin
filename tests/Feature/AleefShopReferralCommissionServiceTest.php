<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\AleefShopReferralCommissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AleefShopReferralCommissionServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_one_invitation_code_can_attribute_multiple_invitees_idempotently(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $code = $service->createInviteCode('customer', 3001);
        $first = $service->attributeInvite($code, 'customer', 3002, 'registration:3002', ['country_code' => 'BD', 'currency_code' => 'BDT']);
        $again = $service->attributeInvite($code, 'customer', 3002, 'registration:3002', ['country_code' => 'BD', 'currency_code' => 'BDT']);
        $second = $service->attributeInvite($code, 'customer', 3003, 'registration:3003', ['country_code' => 'AE', 'currency_code' => 'AED']);

        $this->assertSame((int) $first->id, (int) $again->id);
        $this->assertNotSame((int) $first->id, (int) $second->id);
        $this->assertSame(2, DB::table('am_referral_attributions')->where('referral_code', $code)->whereNotNull('invitee_id')->count());
    }

    public function test_vendor_registration_attribution_is_recorded_against_customer_inviter(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $code = $service->createInviteCode('customer', 3201, 'vendor_invite');
        $attribution = $service->attributeInvite(
            $code,
            'vendor',
            4201,
            'vendor-registration:4201',
            ['store_id' => 5201, 'country_code' => 'AE', 'currency_code' => 'AED']
        );

        $this->assertSame('customer', $attribution->referrer_type);
        $this->assertSame(3201, (int) $attribution->referrer_id);
        $this->assertSame('vendor', $attribution->invitee_type);
        $this->assertSame(4201, (int) $attribution->invitee_id);
        $this->assertSame('registered', $attribution->status);
        $this->assertSame(1, DB::table('am_referral_attributions')
            ->where('source_key', 'vendor-registration:4201')->count());
    }

    public function test_completed_vendor_order_posts_pending_commission_from_published_country_rule(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $code = $service->createInviteCode('customer', 3301, 'vendor_invite');
        $service->attributeInvite($code, 'vendor', 4301, 'vendor-registration:4301', [
            'store_id' => 5301, 'country_id' => 2, 'country_code' => 'AE', 'currency_code' => 'AED',
        ]);

        DB::table('stores')->insert([
            'id' => 5301, 'vendor_id' => 4301, 'zone_id' => 0, 'currency_code' => 'AED',
            'name' => 'Referral Test Store', 'phone' => '0000000000', 'email' => 'referral-test@example.invalid',
            'address' => 'Test', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $ruleId = DB::table('am_commission_rule_versions')->insertGetId([
            'rule_key' => 'vendor_referral', 'commission_type' => 'vendor_referral',
            'scope_type' => 'country', 'scope_id' => 2, 'country_id' => 2, 'country_code' => 'AE',
            'currency_code' => 'AED', 'version' => 1, 'status' => 'published',
            'commission_config' => json_encode(['level_rates' => [1 => 5.0]]),
            'max_levels' => 1, 'created_by' => 1, 'approved_by' => 2,
            'effective_at' => now()->subMinute(), 'published_at' => now()->subMinute(),
            'change_reason' => 'Test published vendor referral rule',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $order = new \\App\\Models\\Order([
            'id' => 6301, 'store_id' => 5301, 'order_status' => 'delivered',
            'payment_status' => 'paid', 'order_amount' => 200.00, 'currency_code' => 'AED',
        ]);
        $keys = $service->assessCompletedVendorReferralOrder($order, now()->addDays(7));

        $this->assertCount(1, $keys);
        $entry = DB::table('am_commission_ledger_entries')->where('source_id', 6301)->first();
        $this->assertNotNull($entry);
        $this->assertSame($ruleId, (int) $entry->commission_rule_version_id);
        $this->assertSame('customer', $entry->beneficiary_type);
        $this->assertSame(3301, (int) $entry->beneficiary_id);
        $this->assertEquals(10.0, (float) $entry->commission_amount);
        $this->assertSame('pending', $entry->status);
    }

    public function test_ten_level_commission_is_pending_and_idempotent(): void
    {
        $service = app(AleefShopReferralCommissionService::class);
        $uplines = [];
        $rates = [];
        for ($level = 1; $level <= 10; $level++) {
            $uplines[] = ['type' => 'affiliate', 'id' => 9000 + $level];
            $rates[$level] = 1.0;
        }
        $keys = $service->recordTenLevelCommission('order', 777001, 'leadership_commission', 1000, 'AED', $rates, $uplines, 7, 2, 'AE', now()->subSecond());
        $again = $service->recordTenLevelCommission('order', 777001, 'leadership_commission', 1000, 'AED', $rates, $uplines, 7, 2, 'AE', now()->addDays(7));

        $this->assertCount(10, $keys);
        $this->assertCount(10, $again);
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->count());
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->where('status', 'pending')->count());
        $this->assertEquals(100.0, (float) DB::table('am_commission_ledger_entries')->where('source_id', 777001)->sum('commission_amount'));

        $this->assertSame(10, $service->releaseEligibleCommissions('order', 777001));
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->where('status', 'released')->count());
        $this->assertSame(0, $service->releaseEligibleCommissions('order', 777001));

        $this->assertSame(10, $service->reverseCommissions('order', 777001, 'Source order refunded'));
        $this->assertSame(10, DB::table('am_commission_ledger_entries')->where('source_id', 777001)->where('status', 'reversed')->count());
        $this->assertSame(0, $service->reverseCommissions('order', 777001, 'Duplicate refund event'));
    }
}
