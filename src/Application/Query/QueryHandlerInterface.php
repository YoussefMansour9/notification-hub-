<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query;

interface QueryHandlerInterface
{
    /**
     * @return mixed
     */
    public function handle(QueryInterface $query);
}