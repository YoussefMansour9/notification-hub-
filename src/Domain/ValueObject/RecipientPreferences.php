<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class RecipientPreferences
{
    public function __construct(
        public bool $emailEnabled = true,
        public bool $smsEnabled = true,
        public bool $pushEnabled = true,
        public bool $slackEnabled = true,
        public bool $webhookEnabled = true,
    ) {
    }

    public function isEnabled(ChannelType $type): bool
    {
        return match ($type) {
            ChannelType::EMAIL => $this->emailEnabled,
            ChannelType::SMS => $this->smsEnabled,
            ChannelType::PUSH => $this->pushEnabled,
            ChannelType::SLACK => $this->slackEnabled,
            ChannelType::WEBHOOK => $this->webhookEnabled,
        };
    }
}
