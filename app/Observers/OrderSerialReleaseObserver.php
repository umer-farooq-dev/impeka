<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\New\ProductSerialService;

/**
 * Gives bag serials back to their product when an order is canceled, failed or returned,
 * so the same physical bag can be sold to the next customer.
 */
class OrderSerialReleaseObserver
{
    public function __construct(private readonly ProductSerialService $productSerialService) {}

    public function updated(Order $order): void
    {
        if ($order->wasChanged('order_status') && in_array($order->order_status, ProductSerialService::RELEASE_ORDER_STATUSES, true)) {
            $this->productSerialService->releaseForOrder(orderId: (int) $order->id);
        }
    }
}
