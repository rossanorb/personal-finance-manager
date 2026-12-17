<?php

namespace App\Application\Auth\Port;

use App\Domain\User\Model\UserId;

interface TokenIssuerInterface
{
    public function issueToken(UserId $userId, string $deviceName): string;
}
