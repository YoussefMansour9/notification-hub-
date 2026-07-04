-- MySQL Schema for notification-hub
-- Run this to set up the database before using PdoDeliveryRepository

CREATE TABLE IF NOT EXISTS deliveries (
    id VARCHAR(255) PRIMARY KEY,
    notification_id VARCHAR(255),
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
    updated_at DATETIME NOT NULL,
    INDEX idx_status (status),
    UNIQUE INDEX idx_idempotency_channel (idempotency_key, channel_type),
    INDEX idx_recipient_id (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id VARCHAR(255) NOT NULL,
    correlation_id VARCHAR(255),
    delay_seconds INT DEFAULT 0,
    created_at DATETIME NOT NULL,
    locked_at DATETIME,
    processed_at DATETIME,
    INDEX idx_available (locked_at, created_at),
    INDEX idx_delivery_id (delivery_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
