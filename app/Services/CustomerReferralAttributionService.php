<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerReferralAttributionService
{
    /**
     * Record a direct customer invitation exactly once per registered invitee.
     * The referral code is deliberately not unique: one code may invite many customers.
     */
    public function recordRegistration(
        int $referrerId,
        int $inviteeId,
        string $referralCode,
        ?int $countryId = null,
        ?string $countryCode = null,
        ?string $currencyCode = null
    ): bool {
        if ($referrerId < 1 || $inviteeId < 1 || $referrerId === $inviteeId
            || trim($referralCode) === '' || ! Schema::hasTable('am_referral_attributions')) {
            return false;
        }

        return DB::table('am_referral_attributions')->insertOrIgnore([
            'referral_code' => $referralCode,
            'referrer_type' => 'customer',
            'referrer_id' => $referrerId,
            'invitee_type' => 'customer',
            'invitee_id' => $inviteeId,
            'channel' => 'invite',
            'status' => 'registered',
            'country_id' => $countryId,
            'country_code' => $countryCode,
            'currency_code' => $currencyCode,
            'source_key' => 'customer-registration:' . $inviteeId,
            'registered_at' => now(),
            'attribution_snapshot' => json_encode([
                'referral_code' => $referralCode,
                'referrer_id' => $referrerId,
                'invitee_id' => $inviteeId,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }
}
