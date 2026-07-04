<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Provider;

use NotificationHub\Domain\ValueObject\ChannelType;
use Psr\Log\LoggerInterface;

final class SendGridProvider implements EmailProviderInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function send(string $to, string $subject, string $body, array $headers = []): void
    {
        // TODO: Integrate with SendGrid API
        // For now, log the attempt for testing
        $this->logger?->info('SendGridProvider.send called', [
            'to' => $to,
            'subject' => $subject,
        ]);
    }

    public function supports(ChannelType $type): bool
    {
        return $type === ChannelType::EMAIL;
    }
}
