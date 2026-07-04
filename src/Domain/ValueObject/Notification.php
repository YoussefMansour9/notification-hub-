<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class Notification
{
    public function __construct(
        public string $subject,
        public string $body,
        public array $metadata = [],
        public ?string $id = null,
    ) {
        if (empty($this->subject)) {
            throw new \InvalidArgumentException('Notification subject cannot be empty.');
        }
        if (empty(trim($this->body))) {
            throw new \InvalidArgumentException('Notification body cannot be empty.');
        }
    }
}
