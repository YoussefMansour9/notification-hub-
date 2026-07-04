<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure;

use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Infrastructure\Queue\DatabaseQueue;
use NotificationHub\Infrastructure\Bus\InMemoryCommandBus;
use NotificationHub\Infrastructure\Bus\InMemoryEventDispatcher;
use NotificationHub\Infrastructure\Bus\InMemoryQueryBus;
use NotificationHub\Infrastructure\Persistence\PdoDeliveryRepository;
use NotificationHub\Infrastructure\Encryptor\AesGcmEncryptor;
use NotificationHub\Application\Command\Handler\CancelDeliveryCommandHandler;
use NotificationHub\Application\Command\Handler\RetryFailedDeliveryCommandHandler;
use NotificationHub\Application\Command\Handler\SendNotificationCommandHandler;
use NotificationHub\Application\Query\Handler\GetDeliveryHistoryQueryHandler;
use NotificationHub\Application\Query\Handler\GetPendingDeliveriesQueryHandler;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\Event\EventDispatcherInterface;
use NotificationHub\Domain\Metrics\MetricsInterface;
use NotificationHub\Domain\ValueObject\ClockInterface;

final class ServiceProvider
{
    private ?\PDO $pdo = null;
    private ?DeliveryRepositoryInterface $deliveryRepository = null;
    private ?InMemoryCommandBus $commandBus = null;
    private ?InMemoryQueryBus $queryBus = null;
    private ?InMemoryEventDispatcher $eventDispatcher = null;
    private ?ClockInterface $clock = null;
    private ?MetricsInterface $metrics = null;
    private ?QueueInterface $queue = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
    ) {
    }

    public function pdo(): \PDO
    {
        if ($this->pdo === null) {
            $this->pdo = new \PDO(
                $this->config['database']['dsn'],
                $this->config['database']['username'],
                $this->config['database']['password'],
            );
        }

        return $this->pdo;
    }

    public function clock(): ClockInterface
    {
        if ($this->clock === null) {
            $this->clock = new SystemClock();
        }

        return $this->clock;
    }

    public function metrics(): MetricsInterface
    {
        if ($this->metrics === null) {
            $this->metrics = new NullMetrics();
        }

        return $this->metrics;
    }

    public function eventDispatcher(): EventDispatcherInterface
    {
        if ($this->eventDispatcher === null) {
            $this->eventDispatcher = new InMemoryEventDispatcher();
        }

        return $this->eventDispatcher;
    }

    public function queue(): QueueInterface
    {
        if ($this->queue === null) {
            $this->queue = new DatabaseQueue($this->pdo());
        }

        return $this->queue;
    }

    public function deliveryRepository(): DeliveryRepositoryInterface
    {
        if ($this->deliveryRepository === null) {
            $this->deliveryRepository = new PdoDeliveryRepository(
                $this->pdo(),
                $this->clock(),
                new AesGcmEncryptor($this->config['encryptor']['key'] ?? "change-this-in-production"),
            );
        }

        return $this->deliveryRepository;
    }

    public function commandBus(): InMemoryCommandBus
    {
        if ($this->commandBus === null) {
            $this->commandBus = new InMemoryCommandBus();

            $repository = $this->deliveryRepository();

            $this->commandBus->register(
                \NotificationHub\Application\Command\SendNotificationCommand::class,
                new SendNotificationCommandHandler($repository, $this->queue()),
            );

            $this->commandBus->register(
                \NotificationHub\Application\Command\CancelDeliveryCommand::class,
                new CancelDeliveryCommandHandler($repository),
            );

            $this->commandBus->register(
                \NotificationHub\Application\Command\RetryFailedDeliveryCommand::class,
                new RetryFailedDeliveryCommandHandler($repository, $this->queue()),
            );
        }

        return $this->commandBus;
    }

    public function queryBus(): InMemoryQueryBus
    {
        if ($this->queryBus === null) {
            $this->queryBus = new InMemoryQueryBus();

            $repository = $this->deliveryRepository();

            $this->queryBus->register(
                \NotificationHub\Application\Query\GetDeliveryHistoryQuery::class,
                new GetDeliveryHistoryQueryHandler($repository),
            );

            $this->queryBus->register(
                \NotificationHub\Application\Query\GetPendingDeliveriesQuery::class,
                new GetPendingDeliveriesQueryHandler($repository),
            );
        }

        return $this->queryBus;
    }
}
