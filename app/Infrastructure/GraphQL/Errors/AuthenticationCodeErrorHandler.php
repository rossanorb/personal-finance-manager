<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Errors;

use GraphQL\Error\Error;
use Illuminate\Auth\AuthenticationException;
use Nuwave\Lighthouse\Execution\ErrorHandler;

final class AuthenticationCodeErrorHandler implements ErrorHandler
{
    public function __invoke(?Error $error, \Closure $next): ?array
    {
        if ($error === null) {
            return $next(null);
        }

        if ($error->getPrevious() instanceof AuthenticationException) {
            $error = new Error(
                message: $error->getMessage(),
                nodes: $error->getNodes(),
                source: $error->getSource(),
                positions: $error->getPositions(),
                path: $error->getPath(),
                previous: $error->getPrevious(),
                extensions: array_merge($error->getExtensions(), ['code' => 'UNAUTHENTICATED']),
            );
        }

        return $next($error);
    }
}
