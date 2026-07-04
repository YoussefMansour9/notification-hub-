<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query;

use NotificationHub\Domain\ValueObject\DeliveryStatus;

final readonly class GetDeliveryHistoryQuery implements QueryInterface
{
    /**
     * @param DeliveryStatus[]|null $statuses
     */
    public function __construct(
        public string $recipientId,
        public ?array $statuses = null,
        public ?int $limit = null,
        public ?int $offset = null,
    ) {
        if (empty($this->recipientId)) {
            throw new \InvalidArgumentException('Recipient ID cannot be empty.');
        }
    }
}
