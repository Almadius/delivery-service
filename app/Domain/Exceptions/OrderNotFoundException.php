<?php

namespace App\Domain\Exceptions;

final class OrderNotFoundException extends DomainException
{
    public static function forId(int $orderId): self
    {
        return new self("Order [{$orderId}] not found.");
    }
}
