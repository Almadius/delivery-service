<?php

namespace Tests\Unit;

use App\Domain\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_allows_cancellation_from_any_non_terminal_status(): void
    {
        $this->assertTrue(OrderStatus::New->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::Assigned->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::Delivering->canTransitionTo(OrderStatus::Cancelled));
    }

    public function test_blocks_invalid_transitions(): void
    {
        $this->assertFalse(OrderStatus::New->canTransitionTo(OrderStatus::Delivering));
        $this->assertFalse(OrderStatus::Delivered->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Cancelled->canTransitionTo(OrderStatus::New));
    }
}
