<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Bus;

use NotificationHub\Application\Query\QueryBusInterface;
use NotificationHub\Application\Query\QueryHandlerInterface;
use NotificationHub\Application\Query\QueryInterface;

final class InMemoryQueryBus implements QueryBusInterface
{
    /** @var array<class-string<QueryInterface>, QueryHandlerInterface> */
    private array $handlers = [];

    public function dispatch(QueryInterface $query): mixed
    {
        $queryClass = get_class($query);

        if (!isset($this->handlers[$queryClass])) {
            throw new \InvalidArgumentException("No handler registered for query {$queryClass}");
        }

        return $this->handlers[$queryClass]->handle($query);
    }

    public function register(string $queryClass, QueryHandlerInterface $handler): void
    {
        $this->handlers[$queryClass] = $handler;
    }
}
