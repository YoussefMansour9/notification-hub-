<?php

declare(strict_types=1);

$provider = require __DIR__ . '/bootstrap.php';

use NotificationHub\Application\Command\SendNotificationCommand;
use NotificationHub\Domain\ValueObject\ChannelType;

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

header('Content-Type: application/json');

try {
    if ($method === 'POST' && $path === '/api/send') {
        $input = file_get_contents('php://input');
        $data = json_decode($input === false ? '' : $input, true);
        $channels = array_map(fn($c) => ChannelType::from($c), $data['channels'] ?? ['email']);
        
        $command = new SendNotificationCommand(
            notificationId: $data['notificationId'] ?? bin2hex(random_bytes(16)),
            templateId: $data['templateId'] ?? 'default',
            payload: $data['payload'] ?? [],
            recipientId: $data['recipientId'],
            channels: $channels,
            idempotencyKey: $data['idempotencyKey'] ?? null,
        );
        
        $provider->commandBus()->dispatch($command);
        echo json_encode(['status' => 'success']);
        
    } elseif ($method === 'GET' && $path === '/api/deliveries') {
        $query = new \NotificationHub\Application\Query\GetPendingDeliveriesQuery();
        $deliveries = $provider->queryBus()->dispatch($query);
        
        echo json_encode([
            'status' => 'success',
            'data' => array_map(fn($d) => [
                'id' => $d->id()->value,
                'status' => $d->status()->value,
                'channel' => $d->channelType()->value,
                'recipientId' => $d->recipient()->id,
            ], $deliveries),
        ]);
        
    } else {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Not found']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
