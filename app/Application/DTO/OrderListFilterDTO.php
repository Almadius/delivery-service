<?php

namespace App\Application\DTO;

use App\Domain\Enums\OrderStatus;

final readonly class OrderListFilterDTO
{
    public function __construct(
        public int $tenantId,
        public ?OrderStatus $status,
        public ?string $deliveryDate,
        public int $page,
        public int $perPage,
    ) {
    }
}
