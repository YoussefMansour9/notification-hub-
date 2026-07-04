<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Persistence;

use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\Repository\DeliveryRepositoryInterface;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\DeliveryAttempt;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;
use NotificationHub\Domain\ValueObject\Notification;
use NotificationHub\Domain\ValueObject\Recipient;
use NotificationHub\Domain\ValueObject\ClockInterface;
use NotificationHub\Domain\ValueObject\RecipientPreferences;
use NotificationHub\Domain\Encryptor\EncryptorInterface;

final class PdoDeliveryRepository implements DeliveryRepositoryInterface
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly ClockInterface $clock,
        private readonly EncryptorInterface $encryptor,
    ) {
    }

    public function save(Delivery $delivery): void
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');

        // Check if this exact delivery already exists (by id)
        $existingById = $this->findById($delivery->id());
        if ($existingById !== null) {
            $this->updateExisting($delivery, $now);
            return;
        }

        // No pre-check — database enforces (idempotency_key, channel_type) uniqueness via composite unique index.
        // If another process already inserted, the INSERT below will throw a domain-level IdempotencyHitException.

        // Fresh delivery → insert
        try {
            $this->insertNew($delivery, $now);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), '23000') || str_contains(strtolower($e->getMessage()), 'unique')) {
                throw new \DomainException(
                    sprintf('Idempotency hit for key %s on channel %s', $delivery->idempotencyKey(), $delivery->channelType()->value),
                    previous: $e
                );
            }
            throw $e;
        }
    }

    private function updateExisting(Delivery $delivery, string $now): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE deliveries SET
                notification_id = :notification_id,
                notification_subject = :subject,
                notification_body = :body,
                notification_metadata = :metadata,
                recipient_id = :recipient_id,
                recipient_email = :email,
                recipient_phone = :phone,
                recipient_slack_webhook = :slack_webhook,
                recipient_preferences = :preferences,
                channel_type = :channel,
                status = :status,
                idempotency_key = :idempotencyKey,
                attempts = :attempts,
                updated_at = :updated_at
            WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $delivery->id()->value,
            ':notification_id' => $delivery->notification()->id,
            ':subject' => $delivery->notification()->subject,
            ':body' => $delivery->notification()->body,
            ':metadata' => json_encode($delivery->notification()->metadata),
            ':recipient_id' => $delivery->recipient()->id(),
            ':email' => $delivery->recipient()->email(),
            ':phone' => $delivery->recipient()->phone(),
            ':slack_webhook' => $delivery->recipient()->slackWebhook() !== null
                ? $this->encryptor->encrypt($delivery->recipient()->slackWebhook())
                : null,
            ':preferences' => json_encode([
                'email_enabled' => $delivery->recipient()->preferences()->emailEnabled,
                'sms_enabled' => $delivery->recipient()->preferences()->smsEnabled,
                'push_enabled' => $delivery->recipient()->preferences()->pushEnabled,
                'slack_enabled' => $delivery->recipient()->preferences()->slackEnabled,
                'webhook_enabled' => $delivery->recipient()->preferences()->webhookEnabled,
            ]),
            ':channel' => $delivery->channelType()->value,
            ':status' => $delivery->status()->value,
            ':idempotencyKey' => $delivery->idempotencyKey(),
            ':attempts' => json_encode(array_map(fn (DeliveryAttempt $a) => [
                'status' => $a->status->value,
                'attempted_at' => $a->attemptedAt->format('Y-m-d H:i:s'),
                'error_message' => $a->errorMessage,
            ], $delivery->attempts())),
            ':updated_at' => $now,
        ]);
    }

    private function insertNew(Delivery $delivery, string $now): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO deliveries 
            (id, notification_id, notification_subject, notification_body, notification_metadata, 
             recipient_id, recipient_email, recipient_phone, recipient_slack_webhook, recipient_preferences,
             channel_type, status, idempotency_key, attempts, created_at, updated_at)
            VALUES 
            (:id, :notification_id, :subject, :body, :metadata,
             :recipient_id, :email, :phone, :slack_webhook, :preferences,
             :channel, :status, :idempotency_key, :attempts, :created_at, :updated_at)' 
        );

        $stmt->execute([
            ':id' => $delivery->id()->value,
            ':notification_id' => $delivery->notification()->id,
            ':subject' => $delivery->notification()->subject,
            ':body' => $delivery->notification()->body,
            ':metadata' => json_encode($delivery->notification()->metadata),
            ':recipient_id' => $delivery->recipient()->id(),
            ':email' => $delivery->recipient()->email(),
            ':phone' => $delivery->recipient()->phone(),
            ':slack_webhook' => $delivery->recipient()->slackWebhook() !== null
                ? $this->encryptor->encrypt($delivery->recipient()->slackWebhook())
                : null,
            ':preferences' => json_encode([
                'email_enabled' => $delivery->recipient()->preferences()->emailEnabled,
                'sms_enabled' => $delivery->recipient()->preferences()->smsEnabled,
                'push_enabled' => $delivery->recipient()->preferences()->pushEnabled,
                'slack_enabled' => $delivery->recipient()->preferences()->slackEnabled,
                'webhook_enabled' => $delivery->recipient()->preferences()->webhookEnabled,
            ]),
            ':channel' => $delivery->channelType()->value,
            ':status' => $delivery->status()->value,
            ':idempotency_key' => $delivery->idempotencyKey(),
            ':attempts' => json_encode(array_map(fn (DeliveryAttempt $a) => [
                'status' => $a->status->value,
                'attempted_at' => $a->attemptedAt->format('Y-m-d H:i:s'),
                'error_message' => $a->errorMessage,
            ], $delivery->attempts())),
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public function findById(DeliveryId $id): ?Delivery
    {
        $stmt = $this->pdo->prepare('SELECT * FROM deliveries WHERE id = :id');
        $stmt->execute([':id' => $id->value]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * @param ChannelType[]|null $channelTypes
     */
    public function findPending(int $limit = 100, ?array $channelTypes = null): array
    {
        $sql = 'SELECT * FROM deliveries WHERE status = :status';
        $params = [':status' => DeliveryStatus::PENDING->value];

        if ($channelTypes !== null && !empty($channelTypes)) {
            $channelPlaceholders = [];
            foreach (array_values($channelTypes) as $index => $type) {
                $key = ":channel_{$index}";
                $channelPlaceholders[] = $key;
                $params[$key] = $type->value;
            }
            $sql .= ' AND channel_type IN (' . implode(', ', $channelPlaceholders) . ')';
        }

        $sql .= ' ORDER BY created_at DESC';
        $sql .= ' LIMIT :limit';
        $params[':limit'] = $limit;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function findFailed(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM deliveries WHERE status = :status ORDER BY created_at DESC LIMIT :limit');
        $stmt->bindValue(':status', DeliveryStatus::FAILED->value);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function findByIdempotencyKey(string $key): ?Delivery
    {
        $stmt = $this->pdo->prepare('SELECT * FROM deliveries WHERE idempotency_key = :key');
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByIdempotencyAndChannel(string $idempotencyKey, string $channelType): ?Delivery
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM deliveries WHERE idempotency_key = :key AND channel_type = :channel'
        );
        $stmt->execute([
            ':key' => $idempotencyKey,
            ':channel' => $channelType,
        ]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function updateStatus(DeliveryId $id, DeliveryStatus $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE deliveries SET status = :status, updated_at = :updated_at WHERE id = :id');
        $stmt->execute([
            ':id' => $id->value,
            ':status' => $status->value,
            ':updated_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function findByRecipientId(string $recipientId, ?array $statuses = null, ?int $limit = null, ?int $offset = null): array
    {
        $sql = 'SELECT * FROM deliveries WHERE recipient_id = :recipient_id';
        $params = [':recipient_id' => $recipientId];

        if ($statuses !== null && !empty($statuses)) {
            $statusPlaceholders = [];
            foreach (array_values($statuses) as $index => $status) {
                $key = ":status_{$index}";
                $statusPlaceholders[] = $key;
                $params[$key] = $status;
            }
            $sql .= ' AND status IN (' . implode(', ', $statusPlaceholders) . ')';
        }

        $sql .= ' ORDER BY created_at DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT :limit';
            $params[':limit'] = $limit;
        }

        if ($offset !== null) {
            $sql .= ' OFFSET :offset';
            $params[':offset'] = $offset;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn (array $row) => $this->hydrate($row), $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    private function hydrate(array $row): Delivery
    {
        $notification = new Notification(
            id: $row['notification_id'],
            subject: $row['notification_subject'],
            body: $row['notification_body'],
            metadata: json_decode($row['notification_metadata'], true) ?? [],
        );

        $preferences = json_decode($row['recipient_preferences'], true);
        $recipient = new Recipient(
            id: $row['recipient_id'],
            email: $row['recipient_email'],
            phone: $row['recipient_phone'],
            slackWebhook: $row['recipient_slack_webhook'] !== null
                ? $this->encryptor->decrypt($row['recipient_slack_webhook'])
                : null,
            preferences: new RecipientPreferences(
                emailEnabled: $preferences['email_enabled'] ?? true,
                smsEnabled: $preferences['sms_enabled'] ?? true,
                pushEnabled: $preferences['push_enabled'] ?? true,
                slackEnabled: $preferences['slack_enabled'] ?? true,
                webhookEnabled: $preferences['webhook_enabled'] ?? true,
            ),
        );

        $delivery = new Delivery(
            id: new DeliveryId($row['id']),
            notification: $notification,
            recipient: $recipient,
            channelType: ChannelType::from($row['channel_type']),
            status: DeliveryStatus::from($row['status']),
            idempotencyKey: $row['idempotency_key'],
            createdAt: $row['created_at'] !== null ? new \DateTimeImmutable($row['created_at']) : null,
        );

        // Rehydrate attempts using withAttempts to bypass transition validation
        $attempts = json_decode($row['attempts'], true) ?? [];
        $hydratedAttempts = array_map(function (array $attemptData) {
            return new DeliveryAttempt(
                status: DeliveryStatus::from($attemptData['status']),
                attemptedAt: new \DateTimeImmutable($attemptData['attempted_at']),
                errorMessage: $attemptData['error_message'] ?? null,
            );
        }, $attempts);

        return $delivery->withAttempts($hydratedAttempts);
    }
}
