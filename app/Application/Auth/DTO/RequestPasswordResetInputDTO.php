<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

final readonly class RequestPasswordResetInputDTO
{
    public function __construct(public string $email) {}
}
