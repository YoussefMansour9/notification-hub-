<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

enum DeliveryStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case SENT = 'sent';
    case FAILED = 'failed';
    case RETRYING = 'retrying';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';
    case EXHAUSTED = 'exhausted';

    public function canTransitionTo(self $newStatus): bool
    {
        return match ($this) {
            self::PENDING => in_array($newStatus, [self::PROCESSING, self::CANCELLED, self::EXPIRED], true),
            self::PROCESSING => in_array($newStatus, [self::SENT, self::FAILED, self::CANCELLED], true),
            self::FAILED => in_array($newStatus, [self::RETRYING, self::CANCELLED, self::EXHAUSTED], true),
            self::RETRYING => in_array($newStatus, [self::PROCESSING, self::CANCELLED], true),
            default => false,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::SENT, self::CANCELLED, self::EXPIRED, self::EXHAUSTED], true);
    }
}
