<?php

namespace Tests\Feature;

use App\Domain\Enums\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use App\Jobs\CancelStaleOrderJob;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    public function test_rejects_requests_without_api_key(): void
    {
        $this->postJson('/api/orders', [])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Missing X-API-Key header.']);
    }

    public function test_creates_order_with_initial_status_history(): void
    {
        $tenant = $this->createTenant();

        $response = $this->postJson('/api/orders', [
            'external_id' => 'ext-001',
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
        ], $this->withTenant($tenant));

        $response->assertCreated()
            ->assertJsonPath('data.status', OrderStatus::New->value);

        $this->assertDatabaseHas('orders', [
            'tenant_id' => $tenant->id,
            'external_id' => 'ext-001',
            'status' => OrderStatus::New->value,
        ]);

        $this->assertDatabaseHas('order_status_histories', [
            'tenant_id' => $tenant->id,
            'status' => OrderStatus::New->value,
        ]);
    }

    public function test_create_order_is_idempotent_by_external_id(): void
    {
        $tenant = $this->createTenant();
        $payload = [
            'external_id' => 'ext-dup',
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
        ];

        $first = $this->postJson('/api/orders', $payload, $this->withTenant($tenant));
        $second = $this->postJson('/api/orders', $payload, $this->withTenant($tenant));

        $first->assertCreated();
        $second->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertSame(1, Order::query()->count());
    }

    public function test_tenant_cannot_access_other_tenant_order(): void
    {
        $tenantA = $this->createTenant('A', 'key-a');
        $tenantB = $this->createTenant('B', 'key-b');

        $create = $this->postJson('/api/orders', [
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
        ], $this->withTenant($tenantA))->assertCreated();

        $this->getJson('/api/orders/'.$create->json('data.id'), $this->withTenant($tenantB))
            ->assertNotFound();
    }

    public function test_assigns_courier_and_updates_status(): void
    {
        $tenant = $this->createTenant();
        $courier = $this->createCourier($tenant);

        $orderId = $this->postJson('/api/orders', [
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
        ], $this->withTenant($tenant))->json('data.id');

        $this->postJson("/api/orders/{$orderId}/assign", [
            'courier_id' => $courier->id,
        ], $this->withTenant($tenant))
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Assigned->value)
            ->assertJsonPath('data.courier.id', $courier->id);

        $this->assertDatabaseHas('assignments', [
            'tenant_id' => $tenant->id,
            'order_id' => $orderId,
            'courier_id' => $courier->id,
        ]);
    }

    public function test_rejects_invalid_status_transition(): void
    {
        $tenant = $this->createTenant();

        $orderId = $this->postJson('/api/orders', [
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
        ], $this->withTenant($tenant))->json('data.id');

        $this->postJson("/api/orders/{$orderId}/status", [
            'status' => OrderStatus::Delivering->value,
        ], $this->withTenant($tenant))
            ->assertUnprocessable();
    }

    public function test_auto_cancel_stale_new_order(): void
    {
        Carbon::setTestNow('2024-06-01 12:00:00');

        $tenant = $this->createTenant();

        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
            'status' => OrderStatus::New,
        ]);
        $order->created_at = now()->subMinutes(31);
        $order->saveQuietly();

        (new CancelStaleOrderJob($order->id))->handle(
            app(\App\Application\Contracts\OrderRepositoryInterface::class),
            app(\App\Application\Services\OrderService::class),
        );

        $order->refresh();

        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => OrderStatus::Cancelled->value,
        ]);

        Carbon::setTestNow();
    }

    public function test_auto_cancel_is_idempotent(): void
    {
        Carbon::setTestNow('2024-06-01 12:00:00');

        $tenant = $this->createTenant();

        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'customer_name' => 'Alex',
            'phone' => '+79991112233',
            'pickup_address' => 'Street 1',
            'delivery_address' => 'Street 2',
            'delivery_date' => now()->addDay()->toDateString(),
            'status' => OrderStatus::New,
        ]);
        $order->created_at = now()->subMinutes(31);
        $order->saveQuietly();

        $job = new CancelStaleOrderJob($order->id);
        $repository = app(\App\Application\Contracts\OrderRepositoryInterface::class);
        $service = app(\App\Application\Services\OrderService::class);

        $job->handle($repository, $service);
        $job->handle($repository, $service);

        $this->assertSame(1, $order->statusHistories()->count());

        Carbon::setTestNow();
    }
}
