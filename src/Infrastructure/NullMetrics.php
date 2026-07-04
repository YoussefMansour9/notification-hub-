<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure;

use NotificationHub\Domain\Metrics\MetricsInterface;

/**
 * No-op implementation for testing or when metrics are not configured.
 */
final class NullMetrics implements MetricsInterface
{
    public function increment(string $metric, array $tags = []): void
    {
        // No-op
    }

    public function gauge(string $metric, float $value, array $tags = []): void
    {
        // No-op
    }

    public function timing(string $metric, float $milliseconds): void
    {
        // No-op
    }
}
