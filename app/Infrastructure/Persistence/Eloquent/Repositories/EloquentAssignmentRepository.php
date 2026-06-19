<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Contracts\AssignmentRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Assignment;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use Illuminate\Support\Carbon;

final class EloquentAssignmentRepository implements AssignmentRepositoryInterface
{
    public function create(int $tenantId, int $orderId, int $courierId): Assignment
    {
        return Assignment::query()->create([
            'tenant_id' => $tenantId,
            'order_id' => $orderId,
            'courier_id' => $courierId,
            'assigned_at' => Carbon::now(),
        ]);
    }

    public function findLatestForOrder(Order $order): ?Assignment
    {
        return $order->latestAssignment()->with('courier')->first();
    }
}
