<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command;

final readonly class CancelDeliveryCommand implements CommandInterface
{
    public function __construct(
        public string $deliveryId,
        public string $reason,
    ) {
        if (empty($this->deliveryId)) {
            throw new \InvalidArgumentException('Delivery ID cannot be empty.');
        }
    }
}
