<?php
declare(strict_types=1);

namespace NotificationHub\Application\Command\Handler;

use NotificationHub\Application\Command\CommandInterface;
use NotificationHub\Application\Command\CommandHandlerInterface;
use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Application\Queue\QueueMessage;
use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\ValueObject\CorrelationId;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\Notification;
use NotificationHub\Domain\ValueObject\Recipient;

final class SendNotificationCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly DeliveryRepositoryInterface $repository,
        private readonly QueueInterface $queue,
    ) {
    }

    public function handle(CommandInterface $command): void
    {
        /** @var SendNotificationCommand $command */

        $notification = new Notification(
            subject: $command->templateId,
            body: json_encode($command->payload) ?: '',
            id: $command->notificationId,
        );

        foreach ($command->channels as $channelType) {
            $delivery = new Delivery(
                id: DeliveryId::generate(),
                notification: $notification,
                recipient: new Recipient(id: $command->recipientId),
                channelType: $channelType,
                idempotencyKey: $command->idempotencyKey,
            );

            try {
                $this->repository->save($delivery);
            } catch (\DomainException $e) {
                // Idempotency hit — skip duplicate
                continue;
            }

            $this->queue->enqueue(new QueueMessage(
                deliveryId: $delivery->id()->value,
                correlationId: CorrelationId::generate()->value,
            ));
        }
    }
}
