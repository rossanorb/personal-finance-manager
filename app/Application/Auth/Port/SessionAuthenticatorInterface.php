<?php

declare(strict_types=1);

namespace App\Application\Auth\Port;

use App\Domain\User\Model\UserId;

interface SessionAuthenticatorInterface
{
    public function login(UserId $userId): void;
}
