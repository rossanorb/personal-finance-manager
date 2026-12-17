<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

final readonly class ConfirmEmailInputDTO
{
    public function __construct(public string $token) {}
}
