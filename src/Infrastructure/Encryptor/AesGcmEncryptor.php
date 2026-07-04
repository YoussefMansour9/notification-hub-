<?php

declare(strict_types=1);

namespace NotificationHub\Infrastructure\Encryptor;

use NotificationHub\Domain\Encryptor\EncryptorInterface;

/**
 * Default encryptor for production. Uses AES-256-GCM with authentication tag.
 */
final class AesGcmEncryptor implements EncryptorInterface
{
    private readonly string $key;

    public function __construct(string $key)
    {
        $derived = hash('sha256', $key, true);
        if (strlen($derived) !== 32) { // AES-256 requires exactly 32 bytes
            throw new \InvalidArgumentException('Derived key must be exactly 32 bytes');
        }
        $this->key = $derived;
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12); // GCM uses -byte IV
        $tag = '';
        
        $ciphertext = openssl_encrypt($plaintext, 'AES-256-GCM', $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        
        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed: ' . openssl_error_string());
        }
        
        // Store: iv (12 bytes) + tag (16 bytes) + ciphertext
        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $ciphertext): string
    {
        $data = base64_decode($ciphertext);
        
        if (strlen($data) < 28) {
            return ''; // Not enough data for IV + tag
        }
        
        $iv = substr($data, 0, 12);
        $tag = substr($data, 12, 16);
        $encrypted = substr($data, 28);
        
        $decrypted = openssl_decrypt($encrypted, 'AES-256-GCM', $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        
        return $decrypted === false ? '' : $decrypted;
    }
}