<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Contracts\OrderStatusHistoryRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use App\Infrastructure\Persistence\Eloquent\Models\OrderStatusHistory;
use Illuminate\Support\Carbon;

final class EloquentOrderStatusHistoryRepository implements OrderStatusHistoryRepositoryInterface
{
    public function record(
        int $tenantId,
        int $orderId,
        string $status,
        ?array $meta = null,
    ): void {
        OrderStatusHistory::query()->create([
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'status' => $status,
            'meta' => $meta,
            'created_at' => Carbon::now(),
        ]);
    }

    public function loadForOrder(Order $order): void
    {
        $order->load([
            'statusHistories',
            'latestAssignment.courier',
        ]);
    }
}
