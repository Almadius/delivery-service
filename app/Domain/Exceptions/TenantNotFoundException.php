<?php

namespace App\Domain\Exceptions;

final class TenantNotFoundException extends DomainException
{
    public static function forApiKey(): self
    {
        return new self('Invalid or missing tenant API key.');
    }
}
