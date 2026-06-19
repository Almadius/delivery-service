<?php

namespace App\Domain\Exceptions;

final class CourierNotAvailableException extends DomainException
{
    public static function inactive(int $courierId): self
    {
        return new self("Courier [{$courierId}] is not active.");
    }

    public static function notFound(int $courierId): self
    {
        return new self("Courier [{$courierId}] not found.");
    }
}
