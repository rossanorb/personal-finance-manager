<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Errors;

use GraphQL\Error\ClientAware;
use GraphQL\Error\ProvidesExtensions;
use RuntimeException;

final class InvalidVerificationTokenError extends RuntimeException implements ClientAware, ProvidesExtensions
{
    public function __construct()
    {
        parent::__construct('The email verification token is invalid or expired.');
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
        return ['code' => 'INVALID_VERIFICATION_TOKEN'];
    }
}
