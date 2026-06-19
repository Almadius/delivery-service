<?php

namespace App\Application\DTO;

use App\Domain\Enums\OrderStatus;

final readonly class ChangeOrderStatusDTO
{
    public function __construct(
        public int $tenantId,
        public int $orderId,
        public OrderStatus $status,
        public ?array $meta = null,
    ) {
    }
}
