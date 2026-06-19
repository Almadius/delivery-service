<?php

namespace App\Http\Controllers\Api;

use App\Application\Contracts\OrderRepositoryInterface;
use App\Application\DTO\AssignCourierDTO;
use App\Application\DTO\ChangeOrderStatusDTO;
use App\Application\DTO\CreateOrderDTO;
use App\Application\DTO\OrderListFilterDTO;
use App\Application\Services\OrderService;
use App\Application\Services\TenantContext;
use App\Domain\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignCourierRequest;
use App\Http\Requests\ChangeOrderStatusRequest;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly TenantContext $tenantContext,
        private readonly OrderRepositoryInterface $orderRepository,
    ) {
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $tenantId = $this->tenantContext->tenantId();
        $validated = $request->validated();
        $externalId = $validated['external_id'] ?? null;

        $wasExisting = $externalId !== null
            && $this->orderRepository->findByExternalId($tenantId, $externalId) !== null;

        $order = $this->orderService->create(new CreateOrderDTO(
            tenantId: $tenantId,
            externalId: $validated['external_id'] ?? null,
            customerName: $validated['customer_name'],
            phone: $validated['phone'],
            pickupAddress: $validated['pickup_address'],
            deliveryAddress: $validated['delivery_address'],
            deliveryDate: $validated['delivery_date'],
        ));

        return (new OrderResource($order))
            ->response()
            ->setStatusCode($wasExisting ? 200 : 201);
    }

    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $orders = $this->orderService->list(new OrderListFilterDTO(
            tenantId: $this->tenantContext->tenantId(),
            status: isset($validated['status']) ? OrderStatus::from($validated['status']) : null,
            deliveryDate: $validated['delivery_date'] ?? null,
            page: (int) ($validated['page'] ?? 1),
            perPage: (int) ($validated['per_page'] ?? 15),
        ));

        return OrderResource::collection($orders);
    }

    public function show(int $id): OrderResource
    {
        $order = $this->orderService->get(
            tenantId: $this->tenantContext->tenantId(),
            orderId: $id,
        );

        return new OrderResource($order);
    }

    public function assign(int $id, AssignCourierRequest $request): OrderResource
    {
        $order = $this->orderService->assignCourier(new AssignCourierDTO(
            tenantId: $this->tenantContext->tenantId(),
            orderId: $id,
            courierId: (int) $request->validated('courier_id'),
        ));

        return new OrderResource($order);
    }

    public function changeStatus(int $id, ChangeOrderStatusRequest $request): OrderResource
    {
        $validated = $request->validated();

        $order = $this->orderService->changeStatus(new ChangeOrderStatusDTO(
            tenantId: $this->tenantContext->tenantId(),
            orderId: $id,
            status: OrderStatus::from($validated['status']),
            meta: $validated['meta'] ?? null,
        ));

        return new OrderResource($order);
    }
}
