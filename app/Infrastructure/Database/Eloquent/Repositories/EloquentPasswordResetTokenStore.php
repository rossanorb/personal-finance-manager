<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent\Repositories;

use App\Application\Auth\DTO\PasswordResetTokenDTO;
use App\Application\Auth\Port\PasswordResetTokenStoreInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final class EloquentPasswordResetTokenStore implements PasswordResetTokenStoreInterface
{
    public function replaceForEmail(string $email, string $tokenHash, DateTimeImmutable $createdAt): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => $tokenHash,
                'created_at' => $createdAt->format('Y-m-d H:i:s'),
            ],
        );
    }

    public function findByEmail(string $email): ?PasswordResetTokenDTO
    {
        $row = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($row === null) {
            return null;
        }

        return new PasswordResetTokenDTO(
            tokenHash: (string) $row->token,
            createdAt: $row->created_at === null ? null : new DateTimeImmutable((string) $row->created_at),
        );
    }

    public function deleteForEmail(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }
}
