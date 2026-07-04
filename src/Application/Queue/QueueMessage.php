<?php

declare(strict_types=1);

namespace NotificationHub\Application\Queue;

final class QueueMessage
{
    public function __construct(
        public readonly string $deliveryId,
        public readonly string $correlationId,
        public readonly ?int $delaySeconds = null,
        public readonly ?int $messageId = null,
    ) {
    }
}
