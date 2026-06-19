<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Contracts\CourierRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Courier;

final class EloquentCourierRepository implements CourierRepositoryInterface
{
    public function findActiveForTenant(int $tenantId, int $courierId): ?Courier
    {
        return Courier::query()
            ->where('tenant_id', $tenantId)
            ->whereKey($courierId)
            ->where('active', true)
            ->first();
    }
}
