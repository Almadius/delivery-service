<?php

namespace App\Application\Contracts;

use App\Application\DTO\CreateOrderDTO;
use App\Application\DTO\OrderListFilterDTO;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function findByExternalId(int $tenantId, string $externalId): ?Order;

    public function findByIdForTenant(int $tenantId, int $orderId): ?Order;

    public function findById(int $orderId): ?Order;

    public function create(CreateOrderDTO $dto): Order;

    public function paginate(OrderListFilterDTO $filter): LengthAwarePaginator;

    public function updateStatus(Order $order, string $status): Order;

    public function findStaleNewOrders(int $minutesThreshold): iterable;
}
