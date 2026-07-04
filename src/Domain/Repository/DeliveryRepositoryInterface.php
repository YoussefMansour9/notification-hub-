<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Repository;

use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;

interface DeliveryRepositoryInterface
{
    public function save(Delivery $delivery): void;

    public function findById(DeliveryId $id): ?Delivery;

    /**
     * @param \NotificationHub\Domain\ValueObject\ChannelType[]|null $channelTypes
     * @return Delivery[]
     */
    public function findPending(int $limit = 100, ?array $channelTypes = null): array;

    /**
     * @return Delivery[]
     */
    public function findFailed(int $limit = 100): array;

    public function findByIdempotencyAndChannel(string $idempotencyKey, string $channelType): ?Delivery;

    public function findByIdempotencyKey(string $key): ?Delivery;

    /**
     * @param string[] $statuses Array of status values to filter by
     * @return Delivery[]
     */
    public function findByRecipientId(string $recipientId, ?array $statuses = null, ?int $limit = null, ?int $offset = null): array;

    public function updateStatus(DeliveryId $id, DeliveryStatus $status): void;
}
