<?php

namespace App\Services;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Http\Resources\ProCoinTransactionsResource;
use App\Mail\Affiliate\UpgradeMail;
use App\Models\BusinessSetting;
use App\Models\LoyaltyPointTransaction;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Mail;

class AccountProService
{

    private ?int $proStoreId;
    private $businessSettings;
    public function __construct(public User $user)
    {
        $this->businessSettings = array_column(BusinessSetting::whereIn('key', ['pro_store_id', 'pro_point'])->get()->toArray(), 'value', 'key');

        $this->proStoreId = $this->businessSettings['pro_store_id'] ?? null;

        if (!$this->proStoreId) {
            throw new Exception('Pro Account Need a store');
        }
    }

    public function getAccountProRelatedCoinTransactions()
    {

        $loyaltyPointTransactions = LoyaltyPointTransaction::query()
            ->where('user_id', $this->user->id)
            ->where('transaction_type', TransactionTypeEnum::ORDER_PLACE->value)
            ->whereJsonContains('payload->store_id', $this->proStoreId)
            ->paginate(request('per_page', 10));

        return ProCoinTransactionsResource::collection($loyaltyPointTransactions);
    }

    public function convertToProAccount()
    {
        $accountPointNeed =    $this->businessSettings['pro_point'];
        if ($this->user->isProAccount()) {
            return ['error' => true, 'message' => 'Already Pro Account'];
        }
        if ($accountPointNeed <= 0) {
            return ['error' => true, 'message' => 'Pro Account Not Setup in admin, please contact admin'];
        }
        $pointRemaining = $this->user->pro_account_coin - $accountPointNeed;
        if ($pointRemaining < 0) {
            return ['error' => true, 'message' => "Please collect more coin from store, you need more:" . abs($pointRemaining)];
        }


        $this->user->pro_activated_at = now();
        $this->user->update();

        $coinService = app(CoinService::class, [
            'userId' => $this->user->id,
            'transactionTypeEnum'  => TransactionTypeEnum::PRO_ACCOUNT_CONVERT,
            'payload' => [
                'store_id' => $this->proStoreId,
            ]
        ]);

        $coinService->setCoinAmount($accountPointNeed)->insertPoint();

        app(RefererPointService::class)->distributePointAfterAccountUpgrading($this->user);

        try {
            Mail::to($this->user->email)->send(new UpgradeMail($this->user->full_name));
        } catch (Exception $ex) {
            logs()->error("Failed to Send PRO EMAIL", [$ex]);
        }
        
        return ['success' => true, 'message' => ' Successfully Account upgraded'];
    }

    public function addProCoinToUserAccount($storeId, $coin)
    {
        if ($this->proStoreId !== $storeId) return;

        if ($this->user->isProAccount()) return;

        $this->user->pro_account_coin += $coin;
        $this->user->save();
    }

    public function getProAccountStatus()
    {
        if ($this->user->isProAccount()) {
            return ['message' => 'WOW you are pro user, keep purchasing for more reward!!'];
        }

        $accountPointNeed =    $this->businessSettings['pro_point'];
        $pointRemaining = $this->user->pro_account_coin - $accountPointNeed;

        $message = 'No Worries , You need extra ' . abs($pointRemaining) . ' point to earn from Aleef Mart become a pro';

        if ($pointRemaining >= 0)
            $message = "Hurray, Please Hit Upgrade Button and Enjoy Service";

        return ['message' => $message, 'coin' => $this->user->pro_account_coin, 'remaining' => $pointRemaining, 'need' => (int)$accountPointNeed];
    }
}