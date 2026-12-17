<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

use App\Application\User\DTO\UserOutputDTO;

final readonly class AuthOutputDTO
{
    public function __construct(
        public string $accessToken,
        public UserOutputDTO $user,
    ) {}
}
