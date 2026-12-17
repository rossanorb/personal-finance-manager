<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use RuntimeException;

final class EmailAlreadyExistsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Email address is already registered.');
    }
}
