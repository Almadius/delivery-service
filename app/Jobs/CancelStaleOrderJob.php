<?php

namespace App\Jobs;

use App\Application\Contracts\OrderRepositoryInterface;
use App\Application\Services\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CancelStaleOrderJob implements ShouldQueue
{
    use Queueable;

    private const STALE_MINUTES = 30;

    public function __construct(
        public readonly int $orderId,
    ) {
    }

    public function handle(
        OrderRepositoryInterface $orders,
        OrderService $orderService,
    ): void {
        $order = $orders->findById($this->orderId);

        if ($order === null) {
            return;
        }

        $minutes = (int) config('delivery.stale_order_minutes', self::STALE_MINUTES);

        $orderService->cancelStaleOrder($order, $minutes);
    }
}
