<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Channel;

use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\Channel\ChannelInterface;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Application\Contract\SenderInterface;
use NotificationHub\Infrastructure\Provider\EmailProviderInterface;

final class EmailChannel implements ChannelInterface
{
    public function __construct(
        private readonly SenderInterface $provider,
    ) {
    }

    public function send(Delivery $delivery): void
    {
        if (!$this->provider instanceof EmailProviderInterface) {
            throw new \InvalidArgumentException('Provider must implement EmailProviderInterface');
        }
        $this->provider->send(
            to: $delivery->recipient()->email() ?? throw new \InvalidArgumentException('Email required'),
            subject: $delivery->notification()->subject,
            body: $delivery->notification()->body,
        );
    }

    public function supports(ChannelType $type): bool
    {
        return $type === ChannelType::EMAIL;
    }
}
