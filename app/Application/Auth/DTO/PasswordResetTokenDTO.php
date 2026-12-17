<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

use DateTimeImmutable;

final readonly class PasswordResetTokenDTO
{
    public function __construct(
        public string $tokenHash,
        public ?DateTimeImmutable $createdAt,
    ) {}
}
