<?php

declare(strict_types=1);

namespace NotificationHub\Application\Contract;

use NotificationHub\Domain\ValueObject\ChannelType;

interface SenderInterface
{
    public function supports(ChannelType $type): bool;
}
