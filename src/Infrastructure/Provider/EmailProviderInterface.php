<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Provider;

use NotificationHub\Application\Contract\SenderInterface;

interface EmailProviderInterface extends SenderInterface
{
    public function send(string $to, string $subject, string $body, array $headers = []): void;
}
