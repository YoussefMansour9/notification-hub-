<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Event;

use NotificationHub\Domain\ValueObject\CorrelationId;
use NotificationHub\Domain\ValueObject\DeliveryId;

final class DeliveryProcessing implements DomainEventInterface
{
    public function __construct(
        private readonly DeliveryId $deliveryId,
        private readonly CorrelationId $correlationId,
        private readonly \DateTimeImmutable $occurredOn,
    ) {
    }

    public function deliveryId(): DeliveryId
    {
        return $this->deliveryId;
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
