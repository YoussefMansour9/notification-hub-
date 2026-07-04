<?php
declare(strict_types=1);

namespace NotificationHub\Application\Worker;

use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\ValueObject\DeliveryStatus;
use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Application\Queue\QueueMessage;

final class RetryWorker
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
        private readonly QueueInterface $queue,
        private readonly \NotificationHub\Domain\ValueObject\RetryPolicy $retryPolicy,
    ) {
    }

    public function processRetries(): int
    {
        $failed = $this->repository->findFailed(100);
        $count = 0;

        foreach ($failed as $delivery) {
            $attemptCount = count($delivery->attempts());

            // Don't retry if max attempts exceeded; mark as exhausted
            if ($attemptCount >= $this->retryPolicy->maxAttempts) {
                $exhausted = $delivery->transitionTo(DeliveryStatus::EXHAUSTED);
                $this->repository->save($exhausted);
                continue;
            }

            $delay = $this->retryPolicy->calculateDelay($attemptCount + 1);

            // Transition to retrying
            $retrying = $delivery->transitionTo(DeliveryStatus::RETRYING);
            $this->repository->save($retrying);

            // Re-queue with delay
            $this->queue->enqueue(new QueueMessage(
                deliveryId: $delivery->id()->value,
                correlationId: $delivery->idempotencyKey() ?? bin2hex(random_bytes(16)),
                delaySeconds: $delay,
            ));

            $count++;
        }

        return $count;
    }
}
