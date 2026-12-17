<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent\Repositories;

use App\Application\Auth\Port\EmailVerificationTokenStoreInterface;
use App\Domain\User\Model\UserId;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final class EloquentEmailVerificationTokenStore implements EmailVerificationTokenStoreInterface
{
    public function replaceForUser(UserId $userId, string $tokenHash, DateTimeImmutable $expiresAt): void
    {
        DB::table('email_verification_tokens')
            ->where('user_id', $userId->getValue())
            ->delete();

        DB::table('email_verification_tokens')->insert([
            'user_id' => $userId->getValue(),
            'token' => $tokenHash,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
            'consumed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function findUserIdByValidHash(string $tokenHash, DateTimeImmutable $now): ?UserId
    {
        $row = DB::table('email_verification_tokens')
            ->where('token', $tokenHash)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', $now->format('Y-m-d H:i:s'))
            ->first(['user_id']);

        return $row === null ? null : UserId::fromString((string) $row->user_id);
    }

    public function markConsumed(string $tokenHash, DateTimeImmutable $consumedAt): void
    {
        DB::table('email_verification_tokens')
            ->where('token', $tokenHash)
            ->whereNull('consumed_at')
            ->update([
                'consumed_at' => $consumedAt->format('Y-m-d H:i:s'),
                'updated_at' => now(),
            ]);
    }
}
