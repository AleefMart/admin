<?php

namespace App\Services;

use App\Enums\Customer\Coin\TransactionTypeEnum;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class OrderService
{
    protected Store $store;
    protected User $customer;
    protected Collection $orderDetails;

    public function __construct(public Order $order)
    {
        $this->store = $order->store;
        $this->customer = $order->customer;
        $this->orderDetails = $order->details;
    }


    public function distributePointToUser()
    {

        $this->setLoyaltyPointFromStoreAfterOrderDelivered();
    }

    private function getTotalCoinFromItem()
    {
        return $this->orderDetails->sum('coin');
    }

    public function setLoyaltyPointFromStoreAfterOrderDelivered()
    {
        $totalCoinEarn = $this->getTotalCoinFromItem();
        $coinService = app(CoinService::class, [
            'userId' => $this->customer->id,
            'transactionTypeEnum'  => TransactionTypeEnum::ORDER_PLACE,
            'payload' => [
                'order_id' => $this->order->id,
                'store_id' => $this->store->id
            ]
        ]);

        $coinService->createLoyaltyPointTransaction('order_place', $totalCoinEarn);
    }
}
