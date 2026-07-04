<?php

declare(strict_types=1);

namespace NotificationHub\Domain\Entity;

final readonly class Template
{
    public function __construct(
        public string $id,
        public string $subject,
        public string $body,
        public array $variables = [],
        public int $version = 1,
    ) {
        if (empty($this->id)) {
            throw new \InvalidArgumentException('Template ID cannot be empty.');
        }
    }
}
