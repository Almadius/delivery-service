<?php

namespace App\Application\DTO;

final readonly class AssignCourierDTO
{
    public function __construct(
        public int $tenantId,
        public int $orderId,
        public int $courierId,
    ) {
    }
}
