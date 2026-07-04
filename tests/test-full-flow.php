<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Infrastructure\Persistence\PdoDeliveryRepository;
use NotificationHub\Infrastructure\Bus\InMemoryCommandBus;
use NotificationHub\Infrastructure\Bus\InMemoryQueryBus;
use NotificationHub\Infrastructure\SystemClock;
use NotificationHub\Application\Command\Handler\SendNotificationCommandHandler;
use NotificationHub\Application\Query\Handler\GetPendingDeliveriesQueryHandler;
use NotificationHub\Application\Query\GetPendingDeliveriesQuery;

// Use SQLite for testing
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create schema
$pdo->exec('CREATE TABLE deliveries (
    id VARCHAR(255) PRIMARY KEY,
    notification_subject VARCHAR(255),
    notification_body TEXT,
    notification_metadata JSON,
    recipient_id VARCHAR(255),
    recipient_email VARCHAR(255),
    recipient_phone VARCHAR(255),
    recipient_slack_webhook VARCHAR(255),
    recipient_preferences JSON,
    channel_type VARCHAR(50),
    status VARCHAR(50),
    idempotency_key VARCHAR(255),
    attempts JSON,
    created_at DATETIME,
    updated_at DATETIME
)');

$clock = new SystemClock();
$repository = new PdoDeliveryRepository($pdo, $clock);

$commandBus = new InMemoryCommandBus();
$commandBus->register(
    SendNotificationCommand::class,
    new SendNotificationCommandHandler($repository)
);

$queryBus = new InMemoryQueryBus();
$queryBus->register(
    GetPendingDeliveriesQuery::class,
    new GetPendingDeliveriesQueryHandler($repository)
);

echo "=== Notification Hub - Full Flow Test ===\n\n";

try {
    echo "Step 1: Sending notification...\n";

    $command = new SendNotificationCommand(
        notificationId: 'notif-test',
        templateId: 'welcome-template',
        payload: ['userName' => 'John Doe'],
        recipientId: 'user-123',
        channels: [ChannelType::EMAIL, ChannelType::SMS],
        idempotencyKey: 'test-key',
        recipientMeta: [
            'email' => 'john@example.com',
            'phone' => '+1234567890',
            'email_enabled' => true,
            'sms_enabled' => true,
        ],
    );

    $commandBus->dispatch($command);
    echo "OK: Command dispatched to 2 channels\n\n";

    echo "Step 2: Verifying database...\n";
    $pending = $repository->findPending(10);
    echo "OK: Found " . count($pending) . " pending delivery(s)\n";

    foreach ($pending as $delivery) {
        echo "\n  ID: " . $delivery->id()->value . "\n";
        echo "  Status: " . $delivery->status()->value . "\n";
        echo "  Channel: " . $delivery->channelType()->value . "\n";
        echo "  Recipient: " . $delivery->recipient()->id . "\n";
    }

    echo "\nStep 3: Query test...\n";
    $result = $queryBus->dispatch(new GetPendingDeliveriesQuery(limit: 10));
    echo "OK: Query found " . count($result) . " delivery(s)\n";

    echo "\nStep 4: Status transitions...\n";
    if (count($pending) > 0) {
        $d = $pending[0];
        echo "  From: " . $d->status()->value . "\n";
        $processing = $d->transitionTo(\NotificationHub\Domain\ValueObject\DeliveryStatus::PROCESSING);
        echo "  To: " . $processing->status()->value . "\n";
        $sent = $processing->transitionTo(\NotificationHub\Domain\ValueObject\DeliveryStatus::SENT);
        echo "  To: " . $sent->status()->value . " (terminal)\n";
    }

    echo "\n=== All Tests Passed ===\n";

} catch (\Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo "At: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
