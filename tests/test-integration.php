#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Infrastructure\ServiceProvider;

echo "============================================\n";
echo "  Notification Hub - Integration Test      \n";
echo "  SQLite (no MySQL required)               \n";
echo "============================================\n\n";

// Configuration for SQLite (no MySQL needed!)
$config = [
    'database' => [
        'dsn' => 'sqlite::memory:',  // In-memory database
        'username' => '',
        'password' => '',
    ],
    'providers' => [],
];

try {
    // Step 1: Initialize
    echo "Step 1: Initializing...\n";
    $provider = new ServiceProvider($config);
    $pdo = $provider->pdo();
    
    // Create SQLite schema (in-memory needs this every time)
    $pdo->exec('CREATE TABLE IF NOT EXISTS deliveries (
        id TEXT PRIMARY KEY,
        notification_subject TEXT,
        notification_body TEXT,
        notification_metadata TEXT,
        recipient_id TEXT,
        recipient_email TEXT,
        recipient_phone TEXT,
        recipient_slack_webhook TEXT,
        recipient_preferences TEXT,
        channel_type TEXT,
        status TEXT,
        idempotency_key TEXT,
        attempts TEXT,
        created_at TEXT,
        updated_at TEXT
    )');
    echo "   ✓ SQLite in-memory database ready (tables created)\n\n";

    // Step 2: Send notification
    echo "Step 2: Sending notification...\n";
    $command = new SendNotificationCommand(
        notificationId: 'notif-' . uniqid(),
        templateId: 'welcome',
        payload: ['userName' => 'John Doe'],
        recipientId: 'user-123',
        channels: [ChannelType::EMAIL, ChannelType::SMS],
        idempotencyKey: 'test-' . uniqid(),
        recipientMeta: [
            'email' => 'john@example.com',
            'phone' => '+15551234567',
            'email_enabled' => true,
            'sms_enabled' => true,
        ],
    );

    $provider->commandBus()->dispatch($command);
    echo "   ✓ Notification dispatched to " . count($command->channels) . " channels\n\n";

    // Step 3: Verify deliveries
    echo "Step 3: Verifying database...\n";
    $pending = $provider->deliveryRepository()->findPending(10);
    echo "   ✓ Found " . count($pending) . " pending delivery(s)\n";

    foreach ($pending as $i => $delivery) {
        echo "\n   Delivery #" . ($i + 1) . ":\n";
        echo "   - ID: " . $delivery->id()->value . "\n";
        echo "   - Status: " . $delivery->status()->value . "\n";
        echo "   - Channel: " . $delivery->channelType()->value . "\n";
        echo "   - Recipient: " . $delivery->recipient()->email . "\n";
    }

    // Step 4: Query test
    echo "\nStep 4: Testing queries...\n";
    $history = $provider->queryBus()->dispatch(
        new \NotificationHub\Application\Query\GetDeliveryHistoryQuery(
            recipientId: 'user-123',
            limit: 10,
        )
    );
    echo "   ✓ Query returned " . count($history) . " record(s)\n";

    // Summary
    echo "\n============================================\n";
    echo "  SUCCESS                                    \n";
    echo "  " . count($pending) . " deliveries created in SQLite    \n";
    echo "  No MySQL required!                         \n";
    echo "============================================\n";
    echo "\nNext steps:\n";
    echo "  1. Run: vendor/bin/phpunit\n";
    echo "  2. Open: tests/test-integration.php\n";
    echo "  3. Check: ui/index.html for visual testing\n";

} catch (\Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo "At: " . $e->getFile() . ":" . $e->getLine() . "\n";
    exit(1);
}
