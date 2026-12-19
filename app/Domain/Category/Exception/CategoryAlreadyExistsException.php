<?php

declare(strict_types=1);

namespace App\Domain\Category\Exception;

use RuntimeException;

final class CategoryAlreadyExistsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Category already registered.');
    }
}
