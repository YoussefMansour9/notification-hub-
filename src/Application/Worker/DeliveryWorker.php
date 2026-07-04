<?php

declare(strict_types=1);

namespace NotificationHub\Application\Worker;

use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Domain\Channel\ChannelRouterInterface;
use NotificationHub\Domain\Event\DeliveryFailed;
use NotificationHub\Domain\Event\DeliverySent;
use NotificationHub\Domain\Event\EventDispatcherInterface;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\ValueObject\ClockInterface;
use NotificationHub\Domain\ValueObject\CorrelationId;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;

final class DeliveryWorker
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
        private readonly QueueInterface $queue,
        private readonly ChannelRouterInterface $channelRouter,
        private readonly EventDispatcherInterface $events,
        private readonly ClockInterface $clock,
    ) {
    }

    public function processNext(): bool
    {
        $message = $this->queue->dequeue();

        if ($message === null) {
            return false;
        }

        try {
            $delivery = $this->repository->findById(new DeliveryId($message->deliveryId));

            if ($delivery === null) {
                $this->queue->ack($message);
                return true;
            }

            $processing = null;
            try {
                $processing = $delivery->transitionTo(DeliveryStatus::PROCESSING);
                $this->repository->save($processing);

                $this->channelRouter->route($delivery->channelType())->send($processing);

                $sent = $processing->recordAttempt(
                    DeliveryStatus::SENT,
                    $this->clock->now(),
                );
                $this->repository->save($sent);

                $this->events->dispatch(new DeliverySent(
                    deliveryId: $sent->id(),
                    correlationId: new CorrelationId($message->correlationId),
                    occurredOn: $this->clock->now(),
                ));

                $this->queue->ack($message);
            } catch (\Throwable $e) {
                if ($processing === null) {
                    // Failed before reaching PROCESSING — do NOT ack; lock will expire and retry
                    $this->events->dispatch(new DeliveryFailed(
                        deliveryId: $delivery->id(),
                        correlationId: new CorrelationId($message->correlationId),
                        errorMessage: 'Failed to transition to PROCESSING: ' . $e->getMessage(),
                        occurredOn: $this->clock->now(),
                    ));
                    throw $e;
                }

                // Failed after transitioning to PROCESSING — this is a terminal failure, safe to ack
                $failed = $processing->recordAttempt(
                    DeliveryStatus::FAILED,
                    $this->clock->now(),
                    $e->getMessage(),
                );
                $this->repository->save($failed);

                $this->events->dispatch(new DeliveryFailed(
                    deliveryId: $failed->id(),
                    correlationId: new CorrelationId($message->correlationId),
                    errorMessage: $e->getMessage(),
                    occurredOn: $this->clock->now(),
                ));

                $this->queue->ack($message);
            }
        } catch (\Throwable $e) {
            // Outer try: allow PENDING deliveries to be retried when lock expires
            throw $e;
        }

        return true;
    }
}
