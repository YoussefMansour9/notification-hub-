<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command;

final readonly class RetryFailedDeliveryCommand implements CommandInterface
{
    public function __construct(
        public string $deliveryId,
    ) {
        if (empty($this->deliveryId)) {
            throw new \InvalidArgumentException('Delivery ID cannot be empty.');
        }
    }
}
