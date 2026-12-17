<?php

declare(strict_types=1);

namespace App\Domain\User\Exception;

use RuntimeException;

final class EmailNotVerifiedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Email address must be confirmed before login.');
    }
}
