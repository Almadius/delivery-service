<?php

namespace Tests;

use App\Infrastructure\Persistence\Eloquent\Models\Courier;
use App\Infrastructure\Persistence\Eloquent\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function createTenant(string $name = 'Test Tenant', string $apiKey = 'test-api-key'): Tenant
    {
        return Tenant::query()->create([
            'name' => $name,
            'api_key' => $apiKey,
        ]);
    }

    protected function createCourier(Tenant $tenant, bool $active = true): Courier
    {
        return Courier::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Courier Name',
            'phone' => '+79990000000',
            'vehicle_type' => 'car',
            'active' => $active,
        ]);
    }

    protected function withTenant(Tenant $tenant): array
    {
        return ['X-API-Key' => $tenant->api_key];
    }
}
