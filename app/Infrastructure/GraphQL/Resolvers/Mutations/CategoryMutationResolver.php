<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use App\Application\Category\DTO\CreateCategoryInputDTO;
use App\Application\Category\DTO\CreateCategoryOutputDTO;
use App\Domain\User\Model\UserId;
use App\Infrastructure\GraphQL\Errors\CategoryAlreadyExists;
use GraphQL\Error\Error as GraphQLException;
use Nuwave\Lighthouse\Exceptions\AuthenticationException;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class CategoryMutationResolver
{
    public function __construct() {}

    public function createCategory(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): CreateCategoryOutputDTO
    {

        $user = $context->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        $input = new CreateCategoryInputDTO(
            userId: UserId::fromString((string) $user->getAuthIdentifier()),
            name: (string) $args['name'],
            type: (string) $args['type'],
            isFixed: (bool) $args['is_fixed'],
            description: (string) $args['description']
        );

        try {
            return new CreateCategoryOutputDTO(
                name: $input->name,
                type: $input->type,
                isFixed: $input->isFixed,
                description: $input->description
            );
        } catch (GraphQLException $e) {
            throw new CategoryAlreadyExists;
        }
    }
}
