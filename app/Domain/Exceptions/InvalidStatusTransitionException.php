<?php

namespace App\Domain\Exceptions;

use App\Domain\Enums\OrderStatus;

final class InvalidStatusTransitionException extends DomainException
{
    public static function fromTo(OrderStatus $from, OrderStatus $to): self
    {
        return new self(
            "Cannot transition order status from [{$from->value}] to [{$to->value}]."
        );
    }
}
