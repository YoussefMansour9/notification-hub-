<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class DeliveryId
{
    public function __construct(public string $value)
    {
        if (empty($this->value)) {
            throw new \InvalidArgumentException('Delivery ID cannot be empty.');
        }
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)));
    }
}
