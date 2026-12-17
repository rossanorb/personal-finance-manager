<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Queries;

use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class HealthQueryResolver
{
    /**
     * @param  array<string, mixed>  $args
     */
    public function health(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): string
    {
        return 'ok';
    }
}
