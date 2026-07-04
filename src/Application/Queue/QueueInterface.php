<?php

declare(strict_types=1);

namespace NotificationHub\Application\Queue;

interface QueueInterface
{
    public function enqueue(QueueMessage $message): void;

    public function dequeue(): ?QueueMessage;

    public function ack(QueueMessage $message): void;
}
