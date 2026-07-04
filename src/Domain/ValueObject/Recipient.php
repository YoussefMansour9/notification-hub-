<?php
declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

final readonly class Recipient
{
    public function __construct(
        private string $id,
        private ?string $email = null,
        private ?string $phone = null,
        private ?string $slackWebhook = null,
        private RecipientPreferences $preferences = new RecipientPreferences(),
    ) {
        if (empty($this->id)) {
            throw new \InvalidArgumentException('Recipient ID cannot be empty.');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function phone(): ?string
    {
        return $this->phone;
    }

    public function slackWebhook(): ?string
    {
        return $this->slackWebhook;
    }

    public function preferences(): RecipientPreferences
    {
        return $this->preferences;
    }
}
