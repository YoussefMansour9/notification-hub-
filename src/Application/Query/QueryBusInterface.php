<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query;

interface QueryBusInterface
{
    /**
     * @return mixed
     */
    public function dispatch(QueryInterface $query);

    public function register(string $queryClass, QueryHandlerInterface $handler): void;
}