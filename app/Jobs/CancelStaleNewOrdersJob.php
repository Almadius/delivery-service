<?php

namespace App\Jobs;

use App\Application\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CancelStaleNewOrdersJob implements ShouldQueue
{
    use Queueable;

    private const STALE_MINUTES = 30;

    public function handle(OrderRepositoryInterface $orders): void
    {
        $minutes = (int) config('delivery.stale_order_minutes', self::STALE_MINUTES);

        foreach ($orders->findStaleNewOrders($minutes) as $order) {
            CancelStaleOrderJob::dispatch($order->id);
        }
    }
}
