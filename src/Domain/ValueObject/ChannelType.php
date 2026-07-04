<?php

declare(strict_types=1);

namespace NotificationHub\Domain\ValueObject;

enum ChannelType: string
{
    case EMAIL = 'email';
    case SMS = 'sms';
    case PUSH = 'push';
    case SLACK = 'slack';
    case WEBHOOK = 'webhook';
}
