<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Channel;

use NotificationHub\Domain\ValueObject\ChannelType;

interface ChannelRouterInterface
{
    public function route(ChannelType $channelType): ChannelInterface;
}
