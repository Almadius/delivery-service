<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Contracts\OrderRepositoryInterface;
use App\Application\DTO\CreateOrderDTO;
use App\Application\DTO\OrderListFilterDTO;
use App\Domain\Enums\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

final class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findByExternalId(int $tenantId, string $externalId): ?Order
    {
        return Order::query()
            ->where('tenant_id', $tenantId)
            ->where('external_id', $externalId)
            ->first();
    }

    public function findByIdForTenant(int $tenantId, int $orderId): ?Order
    {
        return Order::query()
            ->where('tenant_id', $tenantId)
            ->whereKey($orderId)
            ->first();
    }

    public function findById(int $orderId): ?Order
    {
        return Order::query()->find($orderId);
    }

    public function create(CreateOrderDTO $dto): Order
    {
        return Order::query()->create([
            'tenant_id' => $dto->tenantId,
            'external_id' => $dto->externalId,
            'customer_name' => $dto->customerName,
            'phone' => $dto->phone,
            'pickup_address' => $dto->pickupAddress,
            'delivery_address' => $dto->deliveryAddress,
            'delivery_date' => $dto->deliveryDate,
            'status' => OrderStatus::New,
        ]);
    }

    public function paginate(OrderListFilterDTO $filter): LengthAwarePaginator
    {
        $query = Order::query()
            ->where('tenant_id', $filter->tenantId)
            ->orderByDesc('created_at');

        if ($filter->status !== null) {
            $query->where('status', $filter->status);
        }

        if ($filter->deliveryDate !== null) {
            $query->whereDate('delivery_date', $filter->deliveryDate);
        }

        return $query->paginate(
            perPage: $filter->perPage,
            page: $filter->page,
        );
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->status = $status;
        $order->save();

        return $order;
    }

    public function findStaleNewOrders(int $minutesThreshold): iterable
    {
        return Order::query()
            ->where('status', OrderStatus::New)
            ->where('created_at', '<=', Carbon::now()->subMinutes($minutesThreshold))
            ->cursor();
    }
}
