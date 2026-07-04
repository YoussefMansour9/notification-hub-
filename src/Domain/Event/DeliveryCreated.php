<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Event;

use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\CorrelationId;
use NotificationHub\Domain\ValueObject\DeliveryId;

final class DeliveryCreated implements DomainEventInterface
{
    public function __construct(
        private readonly DeliveryId $deliveryId,
        private readonly ChannelType $channelType,
        private readonly CorrelationId $correlationId,
        private readonly \DateTimeImmutable $occurredOn,
    ) {
    }

    public function deliveryId(): DeliveryId
    {
        return $this->deliveryId;
    }

    public function channelType(): ChannelType
    {
        return $this->channelType;
    }

    public function correlationId(): CorrelationId
    {
        return $this->correlationId;
    }

    public function occurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }
}
