<?php

namespace App\Application\Contracts;

use App\Infrastructure\Persistence\Eloquent\Models\Assignment;
use App\Infrastructure\Persistence\Eloquent\Models\Order;

interface AssignmentRepositoryInterface
{
    public function create(int $tenantId, int $orderId, int $courierId): Assignment;

    public function findLatestForOrder(Order $order): ?Assignment;
}
