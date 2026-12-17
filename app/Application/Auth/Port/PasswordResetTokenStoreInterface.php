<?php

declare(strict_types=1);

namespace App\Application\Auth\Port;

use App\Application\Auth\DTO\PasswordResetTokenDTO;
use DateTimeImmutable;

interface PasswordResetTokenStoreInterface
{
    public function replaceForEmail(string $email, string $tokenHash, DateTimeImmutable $createdAt): void;

    public function findByEmail(string $email): ?PasswordResetTokenDTO;

    public function deleteForEmail(string $email): void;
}
