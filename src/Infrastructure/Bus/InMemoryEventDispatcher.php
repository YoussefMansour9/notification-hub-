<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Bus;

use NotificationHub\Domain\Event\DomainEventInterface;
use NotificationHub\Domain\Event\EventDispatcherInterface;

final class InMemoryEventDispatcher implements EventDispatcherInterface
{
    /** @var array<class-string<DomainEventInterface>, callable[]> */
    private array $listeners = [];

    public function dispatch(DomainEventInterface $event): void
    {
        $eventClass = get_class($event);
        
        if (!isset($this->listeners[$eventClass])) {
            return;
        }

        foreach ($this->listeners[$eventClass] as $listener) {
            $listener($event);
        }
    }

    public function addListener(string $eventClass, callable $listener): void
    {
        if (!isset($this->listeners[$eventClass])) {
            $this->listeners[$eventClass] = [];
        }

        $this->listeners[$eventClass][] = $listener;
    }
}
