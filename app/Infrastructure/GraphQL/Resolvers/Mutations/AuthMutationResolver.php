<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class AuthMutationResolver
{
    public function __construct() {}

    public function login(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info) 
    {
        // Implement your login logic here
        return [
            'access_token' => 'dummy-token',
            'user' => [
                'id' => 1,
                'email' => $args['email'],
            ],
        ];
    }
}