<?php

declare(strict_types=1);

namespace NotificationHub\Tests\Unit\Domain\Aggregate;

use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;
use NotificationHub\Domain\ValueObject\Notification;
use NotificationHub\Domain\ValueObject\Recipient;
use PHPUnit\Framework\TestCase;

final class DeliveryTest extends TestCase
{
    public function testDeliveryStartsPending(): void
    {
        $delivery = $this->createDelivery();

        $this->assertEquals(DeliveryStatus::PENDING, $delivery->status());
    }

    public function testValidTransitionPendingToProcessing(): void
    {
        $delivery = $this->createDelivery();
        $processing = $delivery->transitionTo(DeliveryStatus::PROCESSING);

        $this->assertEquals(DeliveryStatus::PROCESSING, $processing->status());
    }

    public function testInvalidTransitionThrowsException(): void
    {
        $delivery = $this->createDelivery();
        $sent = $delivery->transitionTo(DeliveryStatus::PROCESSING)
            ->transitionTo(DeliveryStatus::SENT);

        $this->expectException(\DomainException::class);
        $sent->transitionTo(DeliveryStatus::PROCESSING);
    }

    public function testRecordAttempt(): void
    {
        $delivery = $this->createDelivery();
        $processing = $delivery->recordAttempt(
            DeliveryStatus::PROCESSING,
            new \DateTimeImmutable()
        );

        $this->assertCount(1, $processing->attempts());
        $this->assertEquals(DeliveryStatus::PROCESSING, $processing->status());
    }

    public function testTerminalStatus(): void
    {
        $delivery = $this->createDelivery();
        $this->assertFalse($delivery->reachedTerminalStatus());

        $sent = $delivery->transitionTo(DeliveryStatus::PROCESSING)
            ->transitionTo(DeliveryStatus::SENT);
        $this->assertTrue($sent->reachedTerminalStatus());
    }

    private function createDelivery(): Delivery
    {
        return new Delivery(
            id: DeliveryId::generate(),
            notification: new Notification('Test', 'Body'),
            recipient: new Recipient('user-1'),
            channelType: ChannelType::EMAIL,
        );
    }
}
