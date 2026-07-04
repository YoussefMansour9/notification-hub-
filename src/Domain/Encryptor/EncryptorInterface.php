<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Encryptor;

interface EncryptorInterface
{
    public function encrypt(string $plaintext): string;

    public function decrypt(string $ciphertext): string;
}