<?php

declare(strict_types=1);

namespace NotificationHub\Application\Query;

use NotificationHub\Domain\ValueObject\ChannelType;

final readonly class GetPendingDeliveriesQuery implements QueryInterface
{
    /**
     * @param ChannelType[]|null $channelTypes
     */
    public function __construct(
        public ?array $channelTypes = null,
        public ?int $limit = null,
    ) {
    }
}
