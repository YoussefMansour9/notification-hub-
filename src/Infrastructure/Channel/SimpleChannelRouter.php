<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Channel;

use NotificationHub\Domain\Channel\ChannelInterface;
use NotificationHub\Domain\Channel\ChannelRouterInterface;
use NotificationHub\Domain\ValueObject\ChannelType;

final class SimpleChannelRouter implements ChannelRouterInterface
{
    /** @var array<string, ChannelInterface> */
    private array $channels = [];

    public function register(ChannelType $channelType, ChannelInterface $channel): void
    {
        $this->channels[$channelType->value] = $channel;
    }

    public function route(ChannelType $channelType): ChannelInterface
    {
        if (!isset($this->channels[$channelType->value])) {
            throw new \RuntimeException(sprintf(
                'No channel registered for type: %s',
                $channelType->value
            ));
        }

        return $this->channels[$channelType->value];
    }
}