<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Channel;

use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\ValueObject\ChannelType;

interface ChannelInterface
{
    public function send(Delivery $delivery): void;

    public function supports(ChannelType $type): bool;
}
