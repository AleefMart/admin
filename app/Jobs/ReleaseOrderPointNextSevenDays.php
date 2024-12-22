<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\AffiliateService;
use App\Services\OrderService;
use App\Services\RefererPointService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReleaseOrderPointNextSevenDays implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    /**
     * Create a new job instance.
     */
    public function __construct(public Order $order) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        if ($this->order->order_status == 'delivered'  && $this->order->payment_status == 'paid') {
            $orderService = new OrderService($this->order);
            $orderService->finalCalculationLoyaltyPointAfterDelivered();
            $orderService->finalCalculationCashBackRewardAfterDelivered();

            $affiliateService =  new AffiliateService;
            $affiliateService->finalCalculationAffiliatePointAfterDelivered($this->order);

            $refererService = new RefererPointService;
            $refererService->finalCalculationPurchaseReferPointAfterDelivered($this->order);
        } else {
            $this->fail("Job Failed to Pending Point Distribute,  Order Status {$this->order->order_status} and payment : {$this->order->payment_status}");
        }
    }
}