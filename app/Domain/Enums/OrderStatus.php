<?php

namespace App\Domain\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Delivering = 'delivering';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        if ($target === self::Cancelled) {
            return $this !== self::Delivered && $this !== self::Cancelled;
        }

        return match ($this) {
            self::New => $target === self::Assigned,
            self::Assigned => $target === self::Delivering,
            self::Delivering => $target === self::Delivered,
            self::Delivered, self::Cancelled => false,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }
}
