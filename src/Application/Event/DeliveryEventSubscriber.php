<?php

declare(strict_types=1);

namespace NotificationHub\Application\Event;

use NotificationHub\Domain\Event\DeliveryCreated;
use NotificationHub\Domain\Event\DeliveryFailed;
use NotificationHub\Domain\Event\DeliverySent;
use NotificationHub\Domain\Metrics\MetricsInterface;
use Psr\Log\LoggerInterface;

final class DeliveryEventSubscriber
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly MetricsInterface $metrics,
    ) {
    }

    public function onDeliveryCreated(DeliveryCreated $event): void
    {
        $this->logger->info('Delivery created', [
            'delivery_id' => $event->deliveryId()->value,
            'correlation_id' => $event->correlationId()->value,
            'channel' => $event->channelType()->value,
        ]);
    }

    public function onDeliverySent(DeliverySent $event): void
    {
        $this->logger->info('Delivery sent', [
            'delivery_id' => $event->deliveryId()->value,
            'correlation_id' => $event->correlationId()->value,
        ]);

        $this->metrics->increment('notifications.sent');
    }

    public function onDeliveryFailed(DeliveryFailed $event): void
    {
        $this->logger->error('Delivery failed', [
            'delivery_id' => $event->deliveryId()->value,
            'correlation_id' => $event->correlationId()->value,
            'error' => $event->errorMessage(),
        ]);

        $this->metrics->increment('notifications.failed');
    }
}
