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
            $this->fulfillment->createForOrder($order);
            $order->refresh();
            if (filled($order->bosta_delivery_id) || filled($order->bosta_tracking_number)) {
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
