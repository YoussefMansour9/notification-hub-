<?php

declare(strict_types=1);

namespace NotificationHub\Application\Result;

use DateTimeImmutable;

final readonly class DeliveryHistoryResult
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $deliveryId,
        public string $notificationId,
        public string $channelType,
        public string $status,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $sentAt,
        public ?string $errorMessage,
        public array $metadata = [],
    ) {
    }
}
