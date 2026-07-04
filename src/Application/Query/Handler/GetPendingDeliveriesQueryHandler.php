<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query\Handler;

use NotificationHub\Application\Query\GetPendingDeliveriesQuery;
use NotificationHub\Application\Query\QueryHandlerInterface;
use NotificationHub\Application\Query\QueryInterface;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;

final class GetPendingDeliveriesQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): array
    {
        /** @var GetPendingDeliveriesQuery $query */

        return $this->repository->findPending(
            $query->limit ?? 100,
            $query->channelTypes,
        );
    }
}