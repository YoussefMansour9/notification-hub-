<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure;

use NotificationHub\Domain\ValueObject\ClockInterface;

final class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
