CREATE TABLE IF NOT EXISTS delivery_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id VARCHAR(255) NOT NULL,
    correlation_id VARCHAR(255) NOT NULL,
    delay_seconds INT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_created_at (created_at)
);
