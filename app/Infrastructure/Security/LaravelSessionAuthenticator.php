<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Auth\Port\SessionAuthenticatorInterface;
use App\Domain\User\Model\UserId;
use App\Infrastructure\Database\Eloquent\UserModel;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use RuntimeException;

final readonly class LaravelSessionAuthenticator implements SessionAuthenticatorInterface
{
    public function __construct(
        private AuthFactory $auth,
    ) {}

    public function login(UserId $userId): void
    {
        $user = UserModel::query()->find($userId->getValue());

        if ($user === null) {
            throw new RuntimeException('User record not found for session authentication.');
        }

        $this->auth->guard('web')->login($user);
    }
}
