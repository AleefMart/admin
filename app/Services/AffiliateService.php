<?php

namespace App\Services;

use Exception;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\AffiliateLink;

class AffiliateService
{


    private function generateTrackingCode(User $user): string
    {
        return implode('-', [
            Str::random(3), // Random prefix
            $user->id . 'aleef' . Str::random(3), // Time-based component
            Str::random(4)  // Random suffix
        ]);
    }

    private function generateItemUrl(Item $item, $code)
    {
        return env('APP_URL') . '/' . $item->slug . '?module_id=' . $item->module_id . '?code=' . $code;
    }


    public function generateAffiliateLink(Item $item, User $user): array
    {
        try {
            $this->validateGenerateLink($user, $item);
            $code = $this->generateTrackingCode($user);

            $affiliateLink = AffiliateLink::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'code' => $code,
                'original_url' => $this->generateItemUrl($item, $code),
                'commission_rate' => $item->affiliate_commission_rate,
                'commission_type' => $item->affiliate_type,
                'expired_at' => $item->affiliate_expires_at
            ]);

            return $this->returnSuccessMessage('successfully link generated', $affiliateLink->toArray());
        } catch (Exception $ex) {
            logs()->error('Failed to generate Affiliate Link', [$ex]);
            return $this->returnErrorMessage($ex->getMessage(), $ex->getCode());
        }
    }


    private function validateGenerateLink(User $user, Item $item): void
    {
        if (!$user->isProAccount()) {
            throw new Exception("User Pro Account Need to generate affiliate account", 422);
        }

        if (!$item->isAffiliateActive() || $item->isAffiliateExpired()) {
            throw new Exception("Invalid Item, maybe inactive or expired", 422);
        }
    }

    private function returnErrorMessage(string $message, int $code)
    {
        return [
            'error' => true,
            'message' => translate($message),
            'code' => $code
        ];
    }

    private function returnSuccessMessage(string $message, array $data = [])
    {
        return [
            'success' => true,
            'message' => translate($message),
            'data' => $data,
            'code' => 200
        ];
    }
}
