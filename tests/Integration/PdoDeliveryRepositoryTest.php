<?php
declare(strict_types=1);

namespace NotificationHub\Tests\Integration;

use PHPUnit\Framework\TestCase;
use NotificationHub\Infrastructure\Persistence\PdoDeliveryRepository;
use NotificationHub\Infrastructure\Encryptor\AesGcmEncryptor;
use NotificationHub\Domain\Aggregate\Delivery;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\Notification;
use NotificationHub\Domain\ValueObject\Recipient;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\DeliveryStatus;

final class PdoDeliveryRepositoryTest extends TestCase
{
    private \PDO $pdo;
    private PdoDeliveryRepository $repository;

    protected function setUp(): void
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec("CREATE TABLE deliveries (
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
        )");

        $this->repository = new PdoDeliveryRepository(
            $this->pdo,
            new \NotificationHub\Infrastructure\SystemClock(),
            new AesGcmEncryptor('test-key-that-is-long-enough-for-hashing')
        );
    }

    private function createDelivery(): Delivery
    {
        return new Delivery(
            id: DeliveryId::generate(),
            notification: new Notification(
                subject: 'Test Subject',
                body: 'Test body',
                id: 'notif-test',
            ),
            recipient: new Recipient(
                id: 'user-123',
                email: 'test@example.com',
                phone: '+15551234567',
            ),
            channelType: ChannelType::EMAIL,
        );
    }

    public function test_save_and_find_by_id(): void
    {
        $delivery = $this->createDelivery();
        $this->repository->save($delivery);

        $found = $this->repository->findById($delivery->id());

        self::assertNotNull($found);
        self::assertSame($delivery->id()->value, $found->id()->value);
        self::assertSame('user-123', $found->recipient()->id());
    }

    public function test_find_pending_returns_only_pending(): void
    {
        $pending = $this->createDelivery();
        $toSend = $this->createDelivery();
        $this->repository->save($pending);
        $this->repository->save($toSend);

        $processing = $toSend->transitionTo(DeliveryStatus::PROCESSING);
        $this->repository->save($processing);
        $sent = $processing->transitionTo(DeliveryStatus::SENT);
        $this->repository->save($sent);

        $result = $this->repository->findPending(10);

        self::assertCount(1, $result);
        self::assertSame(DeliveryStatus::PENDING->value, $result[0]->status()->value);
    }

    public function test_find_by_recipient_id(): void
    {
        $delivery = $this->createDelivery();
        $this->repository->save($delivery);

        $result = $this->repository->findByRecipientId('user-123');

        self::assertCount(1, $result);
        self::assertSame('user-123', $result[0]->recipient()->id());
    }

    public function test_update_status(): void
    {
        $delivery = $this->createDelivery();
        $this->repository->save($delivery);

        $this->repository->updateStatus($delivery->id(), DeliveryStatus::PROCESSING);

        $found = $this->repository->findById($delivery->id());
        self::assertNotNull($found);
        self::assertSame(DeliveryStatus::PROCESSING->value, $found->status()->value);
    }

    public function test_find_by_id_returns_null_for_nonexistent(): void
    {
        $result = $this->repository->findById(DeliveryId::generate());
        self::assertNull($result);
    }

    public function test_find_failed_returns_only_failed(): void
    {
        $failed = $this->createDelivery();
        $pending = $this->createDelivery();
        $this->repository->save($failed);
        $this->repository->save($pending);

        $processing = $failed->transitionTo(DeliveryStatus::PROCESSING);
        $this->repository->save($processing);
        $failedStatus = $processing->transitionTo(DeliveryStatus::FAILED);
        $this->repository->save($failedStatus);

        $result = $this->repository->findFailed(10);

        self::assertCount(1, $result);
        self::assertSame(DeliveryStatus::FAILED->value, $result[0]->status()->value);
    }
}
