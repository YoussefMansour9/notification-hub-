<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Provider;

use NotificationHub\Domain\ValueObject\ChannelType;
use Psr\Log\LoggerInterface;

final class TwilioProvider implements SmsProviderInterface
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function send(string $to, string $message): void
    {
        // TODO: Integrate with Twilio API
        // For now, log the attempt for testing
        $this->logger?->info('TwilioProvider.send called', [
            'to' => $to,
            'message_length' => strlen($message),
        ]);
    }

    public function supports(ChannelType $type): bool
    {
        return $type === ChannelType::SMS;
    }
}
