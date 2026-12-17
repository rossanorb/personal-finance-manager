<?php

declare(strict_types=1);

namespace App\Application\Auth\Port;

use App\Domain\User\Model\UserId;
use DateTimeImmutable;

interface EmailVerificationTokenStoreInterface
{
    public function replaceForUser(UserId $userId, string $tokenHash, DateTimeImmutable $expiresAt): void;

    public function findUserIdByValidHash(string $tokenHash, DateTimeImmutable $now): ?UserId;

    public function markConsumed(string $tokenHash, DateTimeImmutable $consumedAt): void;
}
