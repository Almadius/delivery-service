<?php

namespace App\Application\Contracts;

use App\Infrastructure\Persistence\Eloquent\Models\Tenant;

interface TenantRepositoryInterface
{
    public function findByApiKey(string $apiKey): ?Tenant;
}
