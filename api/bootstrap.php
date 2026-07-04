<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use NotificationHub\Infrastructure\ServiceProvider;

// Initialize with SQLite (no MySQL needed)
$pdo = new PDO('sqlite:' . __DIR__ . '/../data/notification_hub.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create schema if not exists
$pdo->exec('CREATE TABLE IF NOT EXISTS deliveries (
    id TEXT PRIMARY KEY,
    notification_id TEXT,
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

// Create queue table
$pdo->exec('CREATE TABLE IF NOT EXISTS delivery_queue (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    delivery_id TEXT NOT NULL,
    correlation_id TEXT NOT NULL,
    delay_seconds INTEGER DEFAULT 0,
    created_at DATETIME NOT NULL,
    available_at DATETIME NOT NULL,
    locked_at DATETIME,
    processed_at DATETIME
)');

// Return configured ServiceProvider
$config = [
    'database' => [
        'dsn' => 'sqlite:' . __DIR__ . '/../data/notification_hub.db',
        'username' => '',
        'password' => '',
    ],
    'providers' => [],
];

return new ServiceProvider($config);
