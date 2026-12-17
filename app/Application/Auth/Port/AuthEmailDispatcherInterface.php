<?php

declare(strict_types=1);

namespace App\Application\Auth\Port;

use App\Domain\User\Model\UserId;

interface AuthEmailDispatcherInterface
{
    public function dispatchVerificationEmail(UserId $userId): void;

    public function dispatchPasswordResetEmail(string $email): void;
}
