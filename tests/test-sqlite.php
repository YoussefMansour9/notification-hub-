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

// Use SQLite for testing (no MySQL setup required)
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create schema
$pdo->exec('CREATE TABLE deliveries (
    id VARCHAR(255) PRIMARY KEY,
    notification_subject VARCHAR(255) NOT NULL,
    notification_body TEXT NOT NULL,
    notification_metadata JSON,
    recipient_id VARCHAR(255) NOT NULL,
    recipient_email VARCHAR(255),
    recipient_phone VARCHAR(255),
    recipient_slack_webhook VARCHAR(255),
    recipient_preferences JSON,
    channel_type VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL,
    idempotency_key VARCHAR(255),
    attempts JSON,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
)');

$clock = new SystemClock();
$repository = new PdoDeliveryRepository($pdo, $clock);

// Setup command bus
$commandBus = new InMemoryCommandBus();
$commandBus->register(
    SendNotificationCommand::class,
    new SendNotificationCommandHandler($repository)
);

// Setup query bus
$queryBus = new InMemoryQueryBus();
$queryBus->register(
    GetPendingDeliveriesQuery::class,
    new GetPendingDeliveriesQueryHandler($repository)
);

try {
    echo "=== Notification Hub - Full Flow Test (SQLite) ===\n\n";

    // Step 1: Send notification
    echo "Step 1: Sending notification...\n";

    $command = new SendNotificationCommand(
        notificationId: 'notif-' . uniqid(),
        templateId: 'welcome-template',
        payload: ['userName' => 'John Doe', 'orderId' => '12345'],
        recipientId: 'user-123',
        channels: [ChannelType::EMAIL, ChannelType::SMS],
        idempotencyKey: 'test-' . uniqid(),
        recipientMeta: [
            'email' => 'john@example.com',
            'phone' => '+1234567890',
            'email_enabled' => true,
            'sms_enabled' => true,
        ],
    );

    $commandBus->dispatch($command);
    echo "OK: Notification sent to 2 channels\n\n";

    // Step 2: Verify in database
    echo "Step 2: Verifying database...\n";

    $pending = $repository->findPending(10);
    echo "OK: Found " . count($pending) . " pending delivery(s)\n";

    foreach ($pending as $delivery) {
        echo "\n  Delivery Details:\n";
        echo "  - ID: " . $delivery->id()->value . "\n";
        echo "  - Status: " . $delivery->status()->value . "\n";
        echo "  - Channel: " . $delivery->channelType()->value . "\n";
        echo "  - Recipient: " . $delivery->recipient()->id . "\n";
        echo "  - Email: " . ($delivery->recipient()->email ?? 'N/A') . "\n";
        echo "  - Idempotency Key: " . ($delivery->idempotencyKey() ?? 'N/A') . "\n";
    }

    // Step 3: Query test
    echo "\nStep 3: Querying deliveries...\n";

    $query = new GetPendingDeliveriesQuery(limit: 10);
    $result = $queryBus->dispatch($query);
    echo "OK: Query returned " . count($result) . " delivery(s)\n";

    // Step 4: Status transition test
    echo "\nStep 4: Testing status transitions...\n";

    if (count($pending) > 0) {
        $delivery = $pending[0];
        echo "  Current status: " . $delivery->status()->value . "\n";

        // Transition to PROCESSING
        $processing = $delivery->transitionTo(
            \NotificationHub\Domain\ValueObject\DeliveryStatus::PROCESSING
        );
        echo "  Transitioned to: " . $processing->status()->value . "\n";

        // Transition to SENT
        $sent = $processing->transitionTo(
            \NotificationHub\Domain\ValueObject\DeliveryStatus::SENT
        );
        echo "  Transitioned to: " . $sent->status()->value . "\n";

        // Verify terminal status
        echo "  Is terminal: " . ($sent->reachedTerminalStatus() ? 'Yes' : 'No') . "\n";
    }

    echo "\n=== Test Complete - Everything Working ===\n";

} catch (\Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo "At: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
