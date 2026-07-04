<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Infrastructure\ServiceProvider;

// Database configuration - adjust these for your MySQL setup
$config = [
    'database' => [
        'dsn' => $_ENV['DB_DSN'] ?? 'mysql:host=localhost;dbname=notification_hub',
        'username' => $_ENV['DB_USER'] ?? 'root',
        'password' => $_ENV['DB_PASS'] ?? '',
    ],
    'providers' => [
        'sendgrid' => ['api_key' => 'test-key'],
        'twilio' => ['account_sid' => 'test-sid', 'auth_token' => 'test-token'],
    ],
];

try {
    echo "=== Notification Hub Test Script ===\n\n";

    // Initialize service provider
    $provider = new ServiceProvider($config);
    echo "Service Provider initialized\n";

    // Test database connection
    $pdo = $provider->pdo();
    echo "Database connected successfully\n";

    // Test 1: Send notification via Command Bus
    echo "\n--- Test 1: Send Notification ---\n";

    $commandBus = $provider->commandBus();

    $command = new SendNotificationCommand(
        notificationId: 'notif-' . uniqid(),
        templateId: 'welcome-template',
        payload: ['userName' => 'John Doe'],
        recipientId: 'user-123',
        channels: [ChannelType::EMAIL],
        idempotencyKey: 'test-' . uniqid(),
    );

    $commandBus->dispatch($command);
    echo "Command dispatched: SendNotification\n";

    // Verify delivery was created
    $repository = $provider->deliveryRepository();
    $deliveries = $repository->findPending(1);

    if (count($deliveries) > 0) {
        $delivery = $deliveries[0];
        echo "Delivery created: " . $delivery->id()->value . "\n";
        echo "Status: " . $delivery->status()->value . "\n";
        echo "Channel: " . $delivery->channelType()->value . "\n";
    } else {
        echo "WARNING: No pending deliveries found in database\n";
    }

    // Test 2: Query deliveries
    echo "\n--- Test 2: Query Deliveries ---\n";

    $queryBus = $provider->queryBus();
    $query = new \NotificationHub\Application\Query\GetDeliveryHistoryQuery(
        recipientId: 'user-123',
        limit: 10,
    );
    $history = $queryBus->dispatch($query);

    echo "History entries: " . count($history) . "\n";

    // Test 3: Retry policy
    echo "\n--- Test 3: Retry Policy ---\n";

    $retryPolicy = new \NotificationHub\Domain\ValueObject\RetryPolicy(
        maxAttempts: 3,
        initialBackoffSeconds: 60,
        backoffMultiplier: 2.0,
    );

    echo "Retry delays:\n";
    for ($i = 1; $i <= 3; $i++) {
        echo "  Attempt {$i}: " . $retryPolicy->calculateDelay($i) . " seconds\n";
    }

    echo "\n=== Test Complete ===\n";

} catch (\PDOException $e) {
    echo "DATABASE ERROR: " . $e->getMessage() . "\n";
    echo "Make sure MySQL is running and the database/schema exists.\n";
    echo "Run: mysql -u root -p < schema.sql\n";
    exit(1);
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
