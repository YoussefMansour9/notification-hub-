<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Event;

interface EventDispatcherInterface
{
    public function dispatch(DomainEventInterface $event): void;

    public function addListener(string $eventClass, callable $listener): void;
}
