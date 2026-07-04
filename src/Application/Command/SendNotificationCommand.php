<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command;

use DateTimeImmutable;
use NotificationHub\Domain\ValueObject\ChannelType;

final readonly class SendNotificationCommand implements CommandInterface
{
    /**
     * @param array<string, mixed> $payload
     * @param ChannelType[] $channels
     * @param array<string, mixed> $recipientMeta
     */
    public function __construct(
        public string $notificationId,
        public string $templateId,
        public array $payload,
        public string $recipientId,
        public array $channels,
        public ?string $idempotencyKey = null,
        public ?DateTimeImmutable $scheduledAt = null,
        public array $recipientMeta = [],
    ) {
        if (empty($this->notificationId)) {
            throw new \InvalidArgumentException('Notification ID cannot be empty.');
        }

        if (empty($this->templateId)) {
            throw new \InvalidArgumentException('Template ID cannot be empty.');
        }

        if (empty($this->recipientId)) {
            throw new \InvalidArgumentException('Recipient ID cannot be empty.');
        }

        if (empty($this->channels)) {
            throw new \InvalidArgumentException('At least one channel must be specified.');
        }
    }
}
