<?php

declare(strict_types=1);

namespace NotificationHub\Tests\Unit\Domain\ValueObject;

use NotificationHub\Domain\ValueObject\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class RetryPolicyTest extends TestCase
{
    public function testCalculateDelay(): void
    {
        $policy = new RetryPolicy(
            maxAttempts: 3,
            initialBackoffSeconds: 60,
            backoffMultiplier: 2.0,
        );

        // Attempt 1: 60 * 2^0 = 60
        $this->assertEquals(60, $policy->calculateDelay(1));

        // Attempt 2: 60 * 2^1 = 120
        $this->assertEquals(120, $policy->calculateDelay(2));

        // Attempt 3: 60 * 2^2 = 240
        $this->assertEquals(240, $policy->calculateDelay(3));
    }

    public function testMaxBackoffRespected(): void
    {
        $policy = new RetryPolicy(
            maxAttempts: 10,
            initialBackoffSeconds: 1000,
            backoffMultiplier: 10.0,
            maxBackoffSeconds: 3000,
        );

        // Should be capped at 3000
        $this->assertEquals(3000, $policy->calculateDelay(5));
    }

    public function testInvalidMaxAttemptsThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RetryPolicy(maxAttempts: 0);
    }
}
