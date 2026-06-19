<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Contracts\TenantRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\Tenant;

final class EloquentTenantRepository implements TenantRepositoryInterface
{
    public function findByApiKey(string $apiKey): ?Tenant
    {
        return Tenant::query()
            ->where('api_key', $apiKey)
            ->first();
    }
}
