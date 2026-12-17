<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

final readonly class LoginInputDTO
{
    public function __construct(
        public string $email,
        public string $password,
        public string $device = 'api',
    ) {}
}
