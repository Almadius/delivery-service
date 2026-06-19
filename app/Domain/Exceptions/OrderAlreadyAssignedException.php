<?php

namespace App\Domain\Exceptions;

final class OrderAlreadyAssignedException extends DomainException
{
    public static function create(): self
    {
        return new self('Order already has an active courier assignment.');
    }
}
