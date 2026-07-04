<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Encryptor;

use NotificationHub\Domain\Encryptor\EncryptorInterface;

/**
 * Null encryptor that does nothing. Only allowed in test environments.
 * In production, AesGcmEncryptor must be used.
 */
final class NullEncryptor implements EncryptorInterface
{
    public function __construct()
    {
        throw new \RuntimeException(
            'NullEncryptor is not safe for production. Use AesGcmEncryptor instead.'
        );
    }

    public function encrypt(string $plaintext): string
    {
        return $plaintext;
    }

    public function decrypt(string $ciphertext): string
    {
        return $ciphertext;
    }
}