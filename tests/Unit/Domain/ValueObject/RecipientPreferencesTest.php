<?php

declare(strict_types=1);

namespace NotificationHub\Tests\Unit\Domain\ValueObject;

use NotificationHub\Domain\ValueObject\ChannelType;
use NotificationHub\Domain\ValueObject\RecipientPreferences;
use PHPUnit\Framework\TestCase;

final class RecipientPreferencesTest extends TestCase
{
    public function testAllEnabledByDefault(): void
    {
        $prefs = new RecipientPreferences();

        $this->assertTrue($prefs->isEnabled(ChannelType::EMAIL));
        $this->assertTrue($prefs->isEnabled(ChannelType::SMS));
        $this->assertTrue($prefs->isEnabled(ChannelType::PUSH));
        $this->assertTrue($prefs->isEnabled(ChannelType::SLACK));
        $this->assertTrue($prefs->isEnabled(ChannelType::WEBHOOK));
    }

    public function testDisabledChannels(): void
    {
        $prefs = new RecipientPreferences(
            emailEnabled: false,
            smsEnabled: false,
        );

        $this->assertFalse($prefs->isEnabled(ChannelType::EMAIL));
        $this->assertFalse($prefs->isEnabled(ChannelType::SMS));
        $this->assertTrue($prefs->isEnabled(ChannelType::PUSH));
    }
}
