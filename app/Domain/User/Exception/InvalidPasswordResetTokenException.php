<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use RuntimeException;

final class InvalidPasswordResetTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The password reset token is invalid or expired.');
    }
}
