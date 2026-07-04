<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Queue;

use NotificationHub\Application\Queue\QueueInterface;
use NotificationHub\Application\Queue\QueueMessage;

final class DatabaseQueue implements QueueInterface
{
    private ?\DateTimeImmutable $lastLockRelease = null;

    public function __construct(
        private readonly \PDO $pdo,
    ) {
    }

    public function enqueue(QueueMessage $message): void
    {
        $createdAt = new \DateTimeImmutable();
        $delaySeconds = $message->delaySeconds ?? 0;
        $availableAt = $createdAt->modify("+{$delaySeconds} seconds");

        $stmt = $this->pdo->prepare(
            'INSERT INTO delivery_queue 
             (delivery_id, correlation_id, delay_seconds, created_at, available_at) 
             VALUES (:delivery_id, :correlation_id, :delay_seconds, :created_at, :available_at)'
        );

        $stmt->execute([
            ':delivery_id' => $message->deliveryId,
            ':correlation_id' => $message->correlationId,
            ':delay_seconds' => $delaySeconds,
            ':created_at' => $createdAt->format('Y-m-d H:i:s'),
            ':available_at' => $availableAt->format('Y-m-d H:i:s'),
        ]);
    }

    public function dequeue(): ?QueueMessage
    {
        $this->releaseStaleLocksIfNeeded();

        $this->pdo->beginTransaction();

        try {
            $now = new \DateTimeImmutable();

            // Try with SKIP LOCKED first (MySQL 8.0+, PostgreSQL, Oracle)
            try {
                $stmt = $this->pdo->prepare(
                    'SELECT id, delivery_id, correlation_id, delay_seconds 
                     FROM delivery_queue 
                     WHERE available_at <= :now 
                       AND locked_at IS NULL
                     ORDER BY created_at ASC 
                     LIMIT 1 
                     FOR UPDATE SKIP LOCKED'
                );
                $stmt->execute([':now' => $now->format('Y-m-d H:i:s')]);
            } catch (\PDOException $e) {
                // Fallback for MySQL < 8.0, MariaDB, SQLite without SKIP LOCKED
                $this->pdo->rollBack();
                $this->pdo->beginTransaction();

                try {
                    $stmt = $this->pdo->prepare(
                        'SELECT id, delivery_id, correlation_id, delay_seconds 
                         FROM delivery_queue 
                         WHERE available_at <= :now 
                           AND locked_at IS NULL
                         ORDER BY created_at ASC 
                         LIMIT 1 
                         FOR UPDATE'
                    );
                    $stmt->execute([':now' => $now->format('Y-m-d H:i:s')]);
                } catch (\PDOException $e2) {
                    // Final fallback for SQLite which doesn't support FOR UPDATE
                    $this->pdo->rollBack();
                    $this->pdo->beginTransaction();

                    $stmt = $this->pdo->prepare(
                        'SELECT id, delivery_id, correlation_id, delay_seconds 
                         FROM delivery_queue 
                         WHERE available_at <= :now 
                           AND locked_at IS NULL
                         ORDER BY created_at ASC 
                         LIMIT 1'
                    );
                    $stmt->execute([':now' => $now->format('Y-m-d H:i:s')]);
                }
            }

            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                $this->pdo->commit();
                return null;
            }

            // Lock the message
            $lockStmt = $this->pdo->prepare(
                'UPDATE delivery_queue SET locked_at = :now WHERE id = :id'
            );
            $lockStmt->execute([
                ':now' => $now->format('Y-m-d H:i:s'),
                ':id' => $row['id'],
            ]);

            $this->pdo->commit();

            return new QueueMessage(
                deliveryId: $row['delivery_id'],
                correlationId: $row['correlation_id'],
                delaySeconds: $row['delay_seconds'],
                messageId: (int)$row['id'],
            );
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function ack(QueueMessage $message): void
    {
        if ($message->messageId === null) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE delivery_queue SET processed_at = :now WHERE id = :id AND locked_at IS NOT NULL'
        );
        $stmt->execute([
            ':now' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ':id' => $message->messageId,
        ]);

        // Clean up processed messages periodically; immediate delete on ack:
        $delete = $this->pdo->prepare('DELETE FROM delivery_queue WHERE id = :id');
        $delete->execute([':id' => $message->messageId]);
    }

    private function releaseStaleLocksIfNeeded(): void
    {
        $now = new \DateTimeImmutable();
        if ($this->lastLockRelease === null || $now->getTimestamp() - $this->lastLockRelease->getTimestamp() > 60) {
            $this->releaseStaleLocks();
            $this->lastLockRelease = $now;
        }
    }

    private function releaseStaleLocks(): void
    {
        // Release locks older than 5 minutes (workers may have crashed)
        $timeout = (new \DateTimeImmutable())->modify('-5 minutes')->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE delivery_queue SET locked_at = NULL 
             WHERE locked_at IS NOT NULL 
               AND locked_at < :timeout'
        );
        $stmt->execute([':timeout' => $timeout]);
    }
}