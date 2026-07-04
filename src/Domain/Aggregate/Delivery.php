<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Aggregate;

use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\DeliveryAttempt;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;
use NotificationHub\Domain\ValueObject\Notification;
use NotificationHub\Domain\ValueObject\Recipient;

final class Delivery
{
    /** @var DeliveryAttempt[] */
    private array $attempts = [];

    public function __construct(
        private readonly DeliveryId $id,
        private readonly Notification $notification,
        private readonly Recipient $recipient,
        private readonly ChannelType $channelType,
        private DeliveryStatus $status = DeliveryStatus::PENDING,
        private readonly ?string $idempotencyKey = null,
        private readonly ?\DateTimeImmutable $createdAt = null,
    ) {
    }

    public function id(): DeliveryId
    {
        return $this->id;
    }

    public function notification(): Notification
    {
        return $this->notification;
    }

    public function recipient(): Recipient
    {
        return $this->recipient;
    }

    public function channelType(): ChannelType
    {
        return $this->channelType;
    }

    public function status(): DeliveryStatus
    {
        return $this->status;
    }

    public function idempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    public function createdAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function attempts(): array
    {
        return $this->attempts;
    }

    public function transitionTo(DeliveryStatus $newStatus): self
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new \DomainException(
                sprintf('Cannot transition from %s to %s', $this->status->value, $newStatus->value)
            );
        }

        $clone = clone $this;
        $clone->status = $newStatus;
        return $clone;
    }

    public function recordAttempt(DeliveryStatus $status, \DateTimeImmutable $attemptedAt, ?string $errorMessage = null): self
    {
        if (!$this->status->canTransitionTo($status)) {
            throw new \DomainException(
                sprintf('Cannot transition from %s to %s during attempt recording', $this->status->value, $status->value)
            );
        }

        $attempt = new DeliveryAttempt(
            status: $status,
            attemptedAt: $attemptedAt,
            errorMessage: $errorMessage,
        );

        $clone = clone $this;
        $clone->status = $status;
        $clone->attempts[] = $attempt;
        return $clone;
    }

    public function withAttempts(array $attempts): self
    {
        $clone = clone $this;
        $clone->attempts = $attempts;
        return $clone;
    }

    public function reachedTerminalStatus(): bool
    {
        return $this->status->isTerminal();
    }
}
