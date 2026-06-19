<?php

namespace App\Application\Services;

use App\Application\Contracts\TenantRepositoryInterface;
use App\Domain\Exceptions\TenantNotFoundException;
use App\Infrastructure\Persistence\Eloquent\Models\Tenant;

final class TenantContext
{
    private ?Tenant $tenant = null;

    public function __construct(
        private readonly TenantRepositoryInterface $tenants,
    ) {
    }

    public function resolveFromApiKey(string $apiKey): Tenant
    {
        $tenant = $this->tenants->findByApiKey($apiKey);

        if ($tenant === null) {
            throw TenantNotFoundException::forApiKey();
        }

        $this->tenant = $tenant;

        return $tenant;
    }

    public function tenant(): Tenant
    {
        if ($this->tenant === null) {
            throw TenantNotFoundException::forApiKey();
        }

        return $this->tenant;
    }

    public function tenantId(): int
    {
        return $this->tenant()->id;
    }
}
