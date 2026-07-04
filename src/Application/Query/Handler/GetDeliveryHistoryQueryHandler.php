<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query\Handler;

use NotificationHub\Application\Query\GetDeliveryHistoryQuery;
use NotificationHub\Application\Query\QueryHandlerInterface;
use NotificationHub\Application\Query\QueryInterface;
use NotificationHub\Application\Result\DeliveryHistoryResult;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;

final class GetDeliveryHistoryQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
    ) {
    }

    public function handle(QueryInterface $query): array
    {
        /** @var GetDeliveryHistoryQuery $query */

        $statuses = $query->statuses ? array_map(
            fn($status) => $status->value,
            $query->statuses
        ) : null;

        $deliveries = $this->repository->findByRecipientId(
            $query->recipientId,
            $statuses,
            $query->limit,
            $query->offset
        );

        return array_map(function ($delivery) {
            $attempts = $delivery->attempts();
            $latestAttempt = !empty($attempts) ? $attempts[count($attempts) - 1] : null;

            return new DeliveryHistoryResult(
                deliveryId: $delivery->id()->value,
                notificationId: $delivery->notification()->subject, // Using subject as proxy for notificationId in V1
                channelType: $delivery->channelType()->value,
                status: $delivery->status()->value,
                createdAt: $delivery->createdAt() ?? new \DateTimeImmutable(),
                sentAt: $latestAttempt?->attemptedAt,
                errorMessage: $latestAttempt?->errorMessage,
                metadata: $delivery->notification()->metadata,
            );
        }, $deliveries);
    }
}
