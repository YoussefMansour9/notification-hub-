<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Metrics;

interface MetricsInterface
{
    /**
     * Increment a counter metric.
     *
     * @param string $metric e.g. "notifications.sent"
     * @param array<string, string> $tags e.g. ["channel" => "email"]
     */
    public function increment(string $metric, array $tags = []): void;

    /**
     * Record a gauge metric.
     *
     * @param string $metric e.g. "queue.size"
     * @param float $value
     * @param array<string, string> $tags
     */
    public function gauge(string $metric, float $value, array $tags = []): void;

    /**
     * Record a timing metric.
     *
     * @param string $metric e.g. "delivery.duration"
     * @param float $milliseconds
     */
    public function timing(string $metric, float $milliseconds): void;
}
