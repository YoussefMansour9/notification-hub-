<?php

declare(strict_types=1);

namespace NotificationHub\Tests\Unit\Domain\ValueObject;

use NotificationHub\Domain\ValueObject\DeliveryStatus;
use PHPUnit\Framework\TestCase;

final class DeliveryStatusTest extends TestCase
{
    public function testValidTransitions(): void
    {
        $this->assertTrue(DeliveryStatus::PENDING->canTransitionTo(DeliveryStatus::PROCESSING));
        $this->assertTrue(DeliveryStatus::PENDING->canTransitionTo(DeliveryStatus::CANCELLED));
        $this->assertTrue(DeliveryStatus::PROCESSING->canTransitionTo(DeliveryStatus::SENT));
        $this->assertTrue(DeliveryStatus::PROCESSING->canTransitionTo(DeliveryStatus::FAILED));
        $this->assertTrue(DeliveryStatus::PROCESSING->canTransitionTo(DeliveryStatus::CANCELLED));
        $this->assertTrue(DeliveryStatus::FAILED->canTransitionTo(DeliveryStatus::RETRYING));
        $this->assertTrue(DeliveryStatus::FAILED->canTransitionTo(DeliveryStatus::CANCELLED));
        $this->assertTrue(DeliveryStatus::RETRYING->canTransitionTo(DeliveryStatus::PROCESSING));
        $this->assertTrue(DeliveryStatus::RETRYING->canTransitionTo(DeliveryStatus::CANCELLED));
    }

    public function testInvalidTransitions(): void
    {
        $this->assertFalse(DeliveryStatus::SENT->canTransitionTo(DeliveryStatus::PENDING));
        $this->assertFalse(DeliveryStatus::SENT->canTransitionTo(DeliveryStatus::PROCESSING));
        $this->assertFalse(DeliveryStatus::CANCELLED->canTransitionTo(DeliveryStatus::SENT));
        $this->assertFalse(DeliveryStatus::EXPIRED->canTransitionTo(DeliveryStatus::RETRYING));
        $this->assertFalse(DeliveryStatus::PENDING->canTransitionTo(DeliveryStatus::SENT));
    }

    public function testTerminalStatuses(): void
    {
        $this->assertTrue(DeliveryStatus::SENT->isTerminal());
        $this->assertTrue(DeliveryStatus::CANCELLED->isTerminal());
        $this->assertTrue(DeliveryStatus::EXPIRED->isTerminal());
        $this->assertFalse(DeliveryStatus::PENDING->isTerminal());
        $this->assertFalse(DeliveryStatus::PROCESSING->isTerminal());
        $this->assertFalse(DeliveryStatus::FAILED->isTerminal());
        $this->assertFalse(DeliveryStatus::RETRYING->isTerminal());
    }
}
