<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Provider;

use NotificationHub\Application\Contract\SenderInterface;

interface SmsProviderInterface extends SenderInterface
{
    public function send(string $to, string $message): void;
}
