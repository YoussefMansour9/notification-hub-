<?php
declare(strict_types=1);

namespace NotificationHub\Infrastructure\Channel;

use NotificationHub\Application\Contract\SenderInterface;
use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\Channel\ChannelInterface;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Infrastructure\Provider\SmsProviderInterface;

final class SmsChannel implements ChannelInterface
{
    public function __construct(
        private readonly SenderInterface $provider,
    ) {
    }

    public function send(Delivery $delivery): void
    {
        if (!$this->provider instanceof SmsProviderInterface) {
            throw new \InvalidArgumentException('Provider must implement SmsProviderInterface');
        }
        $this->provider->send(
            to: $delivery->recipient()->phone() ?? throw new \InvalidArgumentException('Phone required'),
            message: $delivery->notification()->body,
        );
    }

    public function supports(ChannelType $type): bool
    {
        return $type === ChannelType::SMS;
    }
}
