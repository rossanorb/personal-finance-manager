<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Auth\Port\TokenIssuerInterface;
use App\Domain\User\Model\UserId;
use App\Infrastructure\Database\Eloquent\UserModel;
use RuntimeException;

final class SanctumTokenIssuer implements TokenIssuerInterface
{
    public function issueToken(UserId $userId, string $deviceName): string
    {
        $user = UserModel::query()->find($userId->getValue());

        if (! $user) {
            throw new RuntimeException('User record not found for token issuance.');
        }

        return $user->createToken($deviceName)->plainTextToken;
    }
}
