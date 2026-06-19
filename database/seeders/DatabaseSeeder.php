<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\Courier;
use App\Infrastructure\Persistence\Eloquent\Models\Tenant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alpha = Tenant::query()->firstOrCreate(
            ['api_key' => 'tenant-alpha-key'],
            ['name' => 'Alpha Logistics'],
        );

        $beta = Tenant::query()->firstOrCreate(
            ['api_key' => 'tenant-beta-key'],
            ['name' => 'Beta Delivery'],
        );

        Courier::query()->firstOrCreate(
            ['tenant_id' => $alpha->id, 'phone' => '+79001112233'],
            ['name' => 'Ivan Petrov', 'vehicle_type' => 'car', 'active' => true],
        );

        Courier::query()->firstOrCreate(
            ['tenant_id' => $alpha->id, 'phone' => '+79004445566'],
            ['name' => 'Maria Sidorova', 'vehicle_type' => 'bike', 'active' => true],
        );

        Courier::query()->firstOrCreate(
            ['tenant_id' => $beta->id, 'phone' => '+15551234567'],
            ['name' => 'John Doe', 'vehicle_type' => 'van', 'active' => true],
        );
    }
}
