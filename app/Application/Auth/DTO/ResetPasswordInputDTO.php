<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

final readonly class ResetPasswordInputDTO
{
    public function __construct(
        public string $email,
        public string $token,
        public string $password,
    ) {}
}
