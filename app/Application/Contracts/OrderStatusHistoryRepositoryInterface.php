<?php

namespace App\Application\Contracts;

use App\Infrastructure\Persistence\Eloquent\Models\Order;

interface OrderStatusHistoryRepositoryInterface
{
    public function record(
        int $tenantId,
        int $orderId,
        string $status,
        ?array $meta = null,
    ): void;

    public function loadForOrder(Order $order): void;
}
