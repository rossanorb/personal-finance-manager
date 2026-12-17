<?php

declare(strict_types=1);

namespace App\Application\Auth\Support;

final class TokenHasher
{
    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
