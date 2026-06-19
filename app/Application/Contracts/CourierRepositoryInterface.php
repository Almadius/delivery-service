<?php

namespace App\Application\Contracts;

use App\Infrastructure\Persistence\Eloquent\Models\Courier;

interface CourierRepositoryInterface
{
    public function findActiveForTenant(int $tenantId, int $courierId): ?Courier;
}
