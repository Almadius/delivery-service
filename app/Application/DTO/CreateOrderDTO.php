<?php

namespace App\Application\DTO;

final readonly class CreateOrderDTO
{
    public function __construct(
        public int $tenantId,
        public ?string $externalId,
        public string $customerName,
        public string $phone,
        public string $pickupAddress,
        public string $deliveryAddress,
        public string $deliveryDate,
    ) {
    }
}
