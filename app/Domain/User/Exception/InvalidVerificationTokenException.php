<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use RuntimeException;

final class InvalidVerificationTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The email verification token is invalid or expired.');
    }
}
