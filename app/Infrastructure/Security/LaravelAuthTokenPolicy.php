<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Auth\Port\AuthTokenPolicyInterface;
use DateTimeImmutable;

final class LaravelAuthTokenPolicy implements AuthTokenPolicyInterface
{
    public function verificationTokenExpiresAt(DateTimeImmutable $now): DateTimeImmutable
    {
        $minutes = (int) config('auth.verification.expire', 1440);

        return $now->modify("+{$minutes} minutes");
    }

    public function isPasswordResetTokenExpired(DateTimeImmutable $createdAt, DateTimeImmutable $now): bool
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return $createdAt->modify("+{$minutes} minutes") <= $now;
    }
}
