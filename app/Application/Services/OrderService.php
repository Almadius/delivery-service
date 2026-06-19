<?php

namespace App\Application\Services;

use App\Application\Contracts\AssignmentRepositoryInterface;
use App\Application\Contracts\CourierRepositoryInterface;
use App\Application\Contracts\OrderRepositoryInterface;
use App\Application\Contracts\OrderStatusHistoryRepositoryInterface;
use App\Application\DTO\AssignCourierDTO;
use App\Application\DTO\ChangeOrderStatusDTO;
use App\Application\DTO\CreateOrderDTO;
use App\Application\DTO\OrderListFilterDTO;
use App\Domain\Enums\OrderStatus;
use App\Domain\Exceptions\CourierNotAvailableException;
use App\Domain\Exceptions\InvalidStatusTransitionException;
use App\Domain\Exceptions\OrderAlreadyAssignedException;
use App\Domain\Exceptions\OrderNotFoundException;
use App\Infrastructure\Persistence\Eloquent\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly CourierRepositoryInterface $couriers,
        private readonly AssignmentRepositoryInterface $assignments,
        private readonly OrderStatusHistoryRepositoryInterface $statusHistory,
    ) {
    }

    public function create(CreateOrderDTO $dto): Order
    {
        if ($dto->externalId !== null) {
            $existing = $this->orders->findByExternalId($dto->tenantId, $dto->externalId);

            if ($existing !== null) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($dto): Order {
            $order = $this->orders->create($dto);

            $this->statusHistory->record(
                tenantId: $dto->tenantId,
                orderId: $order->id,
                status: OrderStatus::New->value,
                meta: ['source' => 'order_created'],
            );

            return $order;
        });
    }

    public function list(OrderListFilterDTO $filter): LengthAwarePaginator
    {
        return $this->orders->paginate($filter);
    }

    public function get(int $tenantId, int $orderId): Order
    {
        $order = $this->findOrderOrFail($tenantId, $orderId);
        $this->statusHistory->loadForOrder($order);

        return $order;
    }

    public function assignCourier(AssignCourierDTO $dto): Order
    {
        return DB::transaction(function () use ($dto): Order {
            $order = $this->findOrderOrFail($dto->tenantId, $dto->orderId);

            if ($order->status !== OrderStatus::New) {
                throw InvalidStatusTransitionException::fromTo($order->status, OrderStatus::Assigned);
            }

            if ($order->latestAssignment()->exists()) {
                throw OrderAlreadyAssignedException::create();
            }

            $courier = $this->couriers->findActiveForTenant($dto->tenantId, $dto->courierId);

            if ($courier === null) {
                throw CourierNotAvailableException::notFound($dto->courierId);
            }

            $this->assignments->create($dto->tenantId, $order->id, $courier->id);
            $this->transition($order, OrderStatus::Assigned, ['source' => 'courier_assigned']);

            $this->statusHistory->loadForOrder($order);

            return $order;
        });
    }

    public function changeStatus(ChangeOrderStatusDTO $dto): Order
    {
        return DB::transaction(function () use ($dto): Order {
            $order = $this->findOrderOrFail($dto->tenantId, $dto->orderId);
            $this->transition($order, $dto->status, $dto->meta ?? ['source' => 'manual_status_change']);

            return $order->refresh();
        });
    }

    public function cancelStaleOrder(Order $order, int $minutesThreshold): bool
    {
        return DB::transaction(function () use ($order, $minutesThreshold): bool {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if ($lockedOrder === null || $lockedOrder->status !== OrderStatus::New) {
                return false;
            }

            if ($lockedOrder->created_at->greaterThan(now()->subMinutes($minutesThreshold))) {
                return false;
            }

            $this->transition($lockedOrder, OrderStatus::Cancelled, [
                'source' => 'auto_cancel_stale',
                'reason' => 'Order remained in new status for more than 30 minutes',
            ]);

            return true;
        });
    }

    private function findOrderOrFail(int $tenantId, int $orderId): Order
    {
        $order = $this->orders->findByIdForTenant($tenantId, $orderId);

        if ($order === null) {
            throw OrderNotFoundException::forId($orderId);
        }

        return $order;
    }

    private function transition(Order $order, OrderStatus $target, array $meta): void
    {
        if (! $order->status->canTransitionTo($target)) {
            throw InvalidStatusTransitionException::fromTo($order->status, $target);
        }

        $this->orders->updateStatus($order, $target->value);
        $this->statusHistory->record(
            tenantId: $order->tenant_id,
            orderId: $order->id,
            status: $target->value,
            meta: $meta,
        );

        $order->status = $target;
    }
}
