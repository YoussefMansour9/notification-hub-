<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command\Handler;

use NotificationHub\Application\Command\CommandInterface;
use NotificationHub\Application\Command\CommandHandlerInterface;
use NotificationHub\Application\Command\RetryFailedDeliveryCommand;
use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Application\Queue\QueueMessage;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;

final class RetryFailedDeliveryCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
        private readonly QueueInterface $queue,
    ) {
    }

    public function handle(CommandInterface $command): void
    {
        /** @var RetryFailedDeliveryCommand $command */
        
        $delivery = $this->repository->findById(
            new DeliveryId($command->deliveryId)
        );

        if ($delivery === null) {
            return; // Nothing to retry
        }

        // Can only retry if currently failed
        $retrying = $delivery->transitionTo(DeliveryStatus::RETRYING);
        $this->repository->save($retrying);
        
        $this->queue->enqueue(new QueueMessage(
            deliveryId: $retrying->id()->value,
            correlationId: $retrying->idempotencyKey() ?? bin2hex(random_bytes(16)),
        ));
    }
}
