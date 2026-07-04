<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Event;

use NotificationHub\Domain\ValueObject\CorrelationId;

interface DomainEventInterface
{
    public function occurredOn(): \DateTimeImmutable;

    public function correlationId(): CorrelationId;
}
