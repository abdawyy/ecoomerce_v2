<?php

namespace App\Services;

use App\Models\orders;

class BostaLogistics
{
    public function __construct(
        protected BostaService $shipping,
        protected BostaFulfillmentService $fulfillment,
    ) {
    }

    public function createForOrder(orders $order): void
    {
        if ($this->fulfillment->canFulfill($order)) {
            $outcome = $this->fulfillment->createForOrder($order);
            if ($outcome !== BostaFulfillmentService::OUTCOME_REJECTED
                && $outcome !== BostaFulfillmentService::OUTCOME_AREA) {
                return;
            }
        }

        $this->shipping->createForOrder($order);
    }

    public function cancel(orders $order): void
    {
        $order->refresh();
        if (BostaFulfillmentService::fulfillmentId($order->bosta_delivery_id) !== null) {
            $this->fulfillment->cancel($order);

            return;
        }

        $this->shipping->terminate($order);
    }
}
