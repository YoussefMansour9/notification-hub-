<?php
declare(strict_types=1);

namespace NotificationHub\Tests\Integration;

use PHPUnit\Framework\TestCase;
use NotificationHub\Infrastructure\Queue\DatabaseQueue;
use NotificationHub\Application\Queue\QueueMessage;

final class DatabaseQueueTest extends TestCase
{
    private \PDO $pdo;
    private DatabaseQueue $queue;

    protected function setUp(): void
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec("
            CREATE TABLE delivery_queue (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                delivery_id TEXT NOT NULL,
                correlation_id TEXT NOT NULL,
                delay_seconds INTEGER DEFAULT 0,
                created_at TEXT,
                available_at TEXT,
                locked_at TEXT,
                processed_at TEXT
            )
        ");

        $this->queue = new DatabaseQueue($this->pdo);
    }

    public function test_dequeue_returns_null_when_empty(): void
    {
        $result = $this->queue->dequeue();
        self::assertNull($result);
    }

    public function test_enqueue_and_dequeue_roundtrip(): void
    {
        $message = new QueueMessage(
            deliveryId: 'delivery-123',
            correlationId: 'corr-456',
        );

        $this->queue->enqueue($message);

        $result = $this->queue->dequeue();

        self::assertNotNull($result);
        self::assertSame('delivery-123', $result->deliveryId);
        self::assertSame('corr-456', $result->correlationId);
    }

    public function test_dequeue_orders_messages_by_created_at_fifo(): void
    {
        $first = new QueueMessage(deliveryId: 'first', correlationId: 'c1');
        $second = new QueueMessage(deliveryId: 'second', correlationId: 'c2');

        $this->queue->enqueue($first);
        $this->queue->enqueue($second);

        $result = $this->queue->dequeue();
        self::assertNotNull($result);
        self::assertSame('first', $result->deliveryId);
    }

    public function test_delayed_message_not_immediately_available(): void
    {
        $message = new QueueMessage(
            deliveryId: 'delayed',
            correlationId: 'c',
            delaySeconds: 3600,
        );

        $this->queue->enqueue($message);

        self::assertNull($this->queue->dequeue());
    }

    public function test_ack_removes_message_from_queue(): void
    {
        $message = new QueueMessage(deliveryId: 'ack-test', correlationId: 'c');
        $this->queue->enqueue($message);

        $result = $this->queue->dequeue();
        self::assertNotNull($result);

        $this->queue->ack($result);

        self::assertNull($this->queue->dequeue());
    }
}
