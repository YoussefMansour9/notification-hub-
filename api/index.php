<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Application\Query\GetPendingDeliveriesQuery;
use NotificationHub\Application\Query\GetDeliveryHistoryQuery;
use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\DeliveryId;
use NotificationHub\Domain\ValueObject\DeliveryStatus;

// CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Load bootstrap
/** @var NotificationHub\Infrastructure\ServiceProvider $provider */
$provider = require __DIR__ . '/bootstrap.php';

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$parsedPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!is_string($parsedPath)) {
    $parsedPath = '/';
}
$path = str_replace('/api/', '', $parsedPath);

try {
    switch ($path) {
        case 'send':
            if ($method !== 'POST') {
                throw new \RuntimeException('Method not allowed');
            }
            
            $input = file_get_contents('php://input');
            $data = json_decode($input === false ? '' : $input, true);
            
            if (empty($data['recipientId'])) {
                throw new \RuntimeException('recipientId is required');
            }
            
            $channels = array_map(
                fn($c) => ChannelType::from($c),
                $data['channels'] ?? ['email']
            );
            
            $command = new SendNotificationCommand(
                notificationId: $data['notificationId'] ?? bin2hex(random_bytes(16)),
                templateId: $data['templateId'] ?? 'default',
                payload: $data['payload'] ?? [],
                recipientId: $data['recipientId'],
                channels: $channels,
                idempotencyKey: $data['idempotencyKey'] ?? null,
                recipientMeta: $data['recipientMeta'] ?? [],
            );
            
            $provider->commandBus()->dispatch($command);
            
            echo json_encode(['success' => true, 'message' => 'Notification queued']);
            break;

        case 'deliveries':
            if ($method !== 'GET') {
                throw new \RuntimeException('Method not allowed');
            }
            
            $query = new GetPendingDeliveriesQuery(limit: 100);
            $deliveries = $provider->queryBus()->dispatch($query);
            
            echo json_encode([
                'success' => true,
                'data' => array_map(fn($d) => [
                    'id' => $d->id()->value,
                    'status' => $d->status()->value,
                    'channel' => $d->channelType()->value,
                    'recipient' => $d->recipient()->id,
                    'email' => $d->recipient()->email,
                    'createdAt' => $d->attempts() ? $d->attempts()[0]->attemptedAt->format('Y-m-d H:i:s') : null,
                ], $deliveries)
            ]);
            break;

        case 'history':
            if ($method !== 'GET') {
                throw new \RuntimeException('Method not allowed');
            }
            
            $recipientId = $_GET['recipientId'] ?? 'user-123';
            $query = new GetDeliveryHistoryQuery(recipientId: $recipientId, limit: 50);
            $history = $provider->queryBus()->dispatch($query);
            
            echo json_encode([
                'success' => true,
                'data' => $history
            ]);
            break;

        case 'stats':
            if ($method !== 'GET') {
                throw new \RuntimeException('Method not allowed');
            }
            
            $stmt = $provider->pdo()->query("SELECT COUNT(*) FROM deliveries WHERE status = 'pending'");
            $pending = $stmt ? (int) $stmt->fetchColumn() : 0;

            $stmt = $provider->pdo()->query("SELECT COUNT(*) FROM deliveries WHERE status = 'failed'");
            $failed = $stmt ? (int) $stmt->fetchColumn() : 0;
            
            // Count sent (would need a separate query in production)
            $stmt = $provider->pdo()->query("SELECT COUNT(*) FROM deliveries WHERE status = 'sent'");
            $sent = $stmt ? (int) $stmt->fetchColumn() : 0;
            
            $stmt = $provider->pdo()->query("SELECT COUNT(*) FROM deliveries");
            $total = $stmt ? (int) $stmt->fetchColumn() : 0;
            
            echo json_encode([
                'success' => true,
                'stats' => [
                    'total' => $total,
                    'pending' => $pending,
                    'sent' => $sent,
                    'failed' => $failed,
                ]
            ]);
            break;

        case 'process':
            if ($method !== 'POST') {
                throw new \RuntimeException('Method not allowed');
            }
            
            // Simulate processing the first pending delivery
            $pending = $provider->deliveryRepository()->findPending(1);
            $processed = 0;
            
            foreach ($pending as $delivery) {
                $processing = $delivery->transitionTo(DeliveryStatus::PROCESSING);
                $provider->deliveryRepository()->save($processing);
                
                // Simulate success (90% chance)
                if (mt_rand(1, 100) <= 90) {
                    $sent = $processing->recordAttempt(
                        DeliveryStatus::SENT,
                        new \DateTimeImmutable()
                    );
                    $provider->deliveryRepository()->save($sent);
                } else {
                    $failed = $processing->recordAttempt(
                        DeliveryStatus::FAILED,
                        new \DateTimeImmutable(),
                        'Simulated failure'
                    );
                    $provider->deliveryRepository()->save($failed);
                }
                $processed++;
            }
            
            echo json_encode([
                'success' => true,
                'processed' => $processed,
                'message' => "Processed {$processed} delivery(s)"
            ]);
            break;

        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Not found']);
    }

} catch (\Throwable $e) {
    // Log the actual error internally for debugging
    error_log($e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'An internal error occurred']);
    return;
}
