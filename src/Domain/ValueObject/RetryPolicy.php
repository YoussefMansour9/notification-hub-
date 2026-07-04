<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class RetryPolicy
{
    public function __construct(
        public int $maxAttempts = 3,
        public int $initialBackoffSeconds = 60,
        public float $backoffMultiplier = 2.0,
        public int $maxBackoffSeconds = 3600,
    ) {
        if ($this->maxAttempts < 1) {
            throw new \InvalidArgumentException('Max attempts must be at least 1');
        }
    }

    public function calculateDelay(int $attemptNumber): int
    {
        $delay = $this->initialBackoffSeconds * pow($this->backoffMultiplier, $attemptNumber - 1);
        return (int) min($delay, $this->maxBackoffSeconds);
    }
}
