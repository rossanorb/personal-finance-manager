<?php

declare(strict_types=1);

namespace App\Application\Auth\Port;

use DateTimeImmutable;

interface AuthTokenPolicyInterface
{
    public function verificationTokenExpiresAt(DateTimeImmutable $now): DateTimeImmutable;

    public function isPasswordResetTokenExpired(DateTimeImmutable $createdAt, DateTimeImmutable $now): bool;
}
