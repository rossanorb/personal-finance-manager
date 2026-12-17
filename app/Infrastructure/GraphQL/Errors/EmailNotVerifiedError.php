<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Errors;

use GraphQL\Error\ClientAware;
use GraphQL\Error\ProvidesExtensions;
use RuntimeException;

final class EmailNotVerifiedError extends RuntimeException implements ClientAware, ProvidesExtensions
{
    public function __construct()
    {
        parent::__construct('Email address must be confirmed before login.');
    }

    public function isClientSafe(): bool
    {
        return true;
    }

    /**
     * @return array{code: string}
     */
    public function getExtensions(): array
    {
        return ['code' => 'EMAIL_NOT_VERIFIED'];
    }
}
