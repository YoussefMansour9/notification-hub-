<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class DeliveryAttempt
{
    public function __construct(
        public DeliveryStatus $status,
        public \DateTimeImmutable $attemptedAt,
        public ?string $errorMessage = null,
    ) {
    }
}
