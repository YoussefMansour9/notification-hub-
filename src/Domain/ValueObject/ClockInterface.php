<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
