<?php

namespace App\Services;

use App\Models\User;
use App\Models\Order;
use App\Models\Store;
use App\Models\OrderDetail;
use App\Models\LoyaltyPointTransaction;
use Illuminate\Database\Eloquent\Collection;
use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\CoinSetup;
use App\Models\StoreCoinTransaction;
use Exception;
use Illuminate\Support\Facades\DB;

class OrderService 
{
    protected Store $store;
    protected User $customer;
    protected Collection $orderDetails;
    protected AccountProService $proService;

    public function __construct(public Order $order)
    {
        $this->store = $order->store;
        $this->customer = $order->customer;
        $this->orderDetails = OrderDetail::query()
            ->where('order_id', $order->id)
            ->get();

        $this->proService = new AccountProService($this->customer);
    }


    public function distributePointToUser()
    {

        $totalCoinEarn = $this->getTotalCoinFromItem();
        $coinService = app(CoinService::class, [
            'userId' => $this->customer->id,
            'transactionTypeEnum'  => TransactionTypeEnum::ORDER_PLACE,
            'payload' => [
                'order_id' => $this->order->id,
                'store_id' => $this->store->id
            ],
            'isAccountHit' => false
        ]);

        $coinService->createLoyaltyPointTransaction('order_place', $totalCoinEarn);
    }

    public function distributeCashBackPointToProUser()
    {
        if (!$this->customer->isProAccount()) {
            return;
        }

        $cashBackPoint = CoinSetup::query()
            ->where('action', 'cashback_to_pro')
            ->first();

        if (!$cashBackPoint) {
            logs()->error('Failed to fetch Cash Back Point');
            return;
        }

        $referrerService  = new RefererPointService;
        $adminCommission = $referrerService->getAdminCommissionFromOrder($this->order);

        if (!isset($adminCommission['admin_commission']) || $adminCommission['admin_commission'] <= 0) {
            logs()->error('Failed to distribute coin After Purchase , admin commission is zero or null');
            return false;
        }

        $totalAmount = round(($adminCommission['admin_commission'] * $cashBackPoint->value) / 100);
        $coinService = app(CoinService::class, [
            'userId' => $this->customer->id,
            'transactionTypeEnum'  => TransactionTypeEnum::CASHBACK_REWARD,
            'payload' => [
                'order_id' => $this->order->id,
                'admin_commission' => $adminCommission['admin_commission'],
                'cash_back' => $cashBackPoint->value,
                'total' => $totalAmount
            ],
            'isAccountHit' => false
        ]);

        $coinService->setCoinAmount($totalAmount == 0 ? 1 : $totalAmount)->insertPoint();
    }

    private function getTotalCoinFromItem()
    {
        return $this->orderDetails->sum('coin');
    }


    public function finalCalculationLoyaltyPointAfterDelivered()
    {
        $loyalty = LoyaltyPointTransaction::query()
            ->where('user_id', $this->customer->id)
            ->where('transaction_type', TransactionTypeEnum::ORDER_PLACE->value)
            ->whereJsonContains('payload->store_id', $this->store->id)
            ->whereJsonContains('payload->order_id', $this->order->id)
            ->where('status', 0)
            ->first();


        $storeCoin = StoreCoinTransaction::query()
            ->with('store')
            ->where('user_id', $this->customer->id)
            ->where('action', TransactionTypeEnum::ORDER_PLACE->value)
            ->where('store_id', $this->store->id)
            ->whereJsonContains('payload->order_id', $this->order->id)
            ->where('status', 0)
            ->first();

        if (!$loyalty || !$storeCoin) {
            logs()->error('Failed to Update Status for Both Loyalty and Store Coin, can not find data for Loyalty Point');
            return;
        }

        try {

            DB::beginTransaction();

            $current_balance = $this->customer->loyalty_point + $loyalty->credit;
            $loyalty->status = 1;
            $loyalty->balance = $current_balance;
            $loyalty->save();

            $this->customer->loyalty_point = $current_balance;
            $this->customer->save();

            $store = $storeCoin->store;
            $storeCurrentBalance = $store->coin - $loyalty->credit;

            $storeCoin->current_coin = $storeCurrentBalance;
            $storeCoin->status  = 1;
            $storeCoin->save();


            $store->coin = $storeCurrentBalance;
            $store->save();


            $this->proService->addProCoinToUserAccount($this->store->id, $loyalty->credit);

            DB::commit();
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to credited Affiliate Coin to Customer and Debited from Store Account', [$ex]);

            return;
        }
    }

    public function finalCalculationCashBackRewardAfterDelivered()
    {
        $loyalty = LoyaltyPointTransaction::query()
            ->where('user_id', $this->customer->id)
            ->where('transaction_type', TransactionTypeEnum::CASHBACK_REWARD->value)
            ->whereJsonContains('payload->order_id', $this->order->id)
            ->where('status', 0)
            ->first();

        if (!$loyalty) {
            logs()->error('No Loyalty Cashback reward transaction found for final calculation');
            return;
        }

        try {

            DB::beginTransaction();

            $current_balance = $this->customer->loyalty_point + $loyalty->credit;
            $loyalty->status = 1;
            $loyalty->balance = $current_balance;
            $loyalty->save();

            $this->customer->loyalty_point = $current_balance;
            $this->customer->save();

            DB::commit();
        } catch (Exception $ex) {
            DB::rollBack();
            logs()->error('Failed to credited CashbAck Coin to Customer', [$ex]);
            return;
        }
    }
}