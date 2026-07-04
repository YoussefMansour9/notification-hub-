<?php

declare(strict_types=1);

namespace NotificationHub\Application\Command\Handler;

use NotificationHub\Application\Command\CancelDeliveryCommand;
use NotificationHub\Application\Command\CommandInterface;
use NotificationHub\Application\Command\CommandHandlerInterface;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;

final class CancelDeliveryCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
    ) {
    }

    public function handle(CommandInterface $command): void
    {
        /** @var CancelDeliveryCommand $command */
        
        $delivery = $this->repository->findById(
            new \NotificationHub\Domain\ValueObject\DeliveryId($command->deliveryId)
        );

        if ($delivery === null) {
            return; // Idempotency: nothing to cancel
        }

        // Cancel only if not already terminal
        if (!$delivery->reachedTerminalStatus()) {
            $cancelled = $delivery->transitionTo(
                \NotificationHub\Domain\ValueObject\DeliveryStatus::CANCELLED
            );
            $this->repository->save($cancelled);
        }
    }
}
