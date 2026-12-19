<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;
use App\Application\Category\DTO\CreateCategoryInputDTO;
use App\Application\Category\DTO\CreateCategoryOutputDTO;
use App\Domain\Category\Exception\CategoryAlreadyExistsException;
use App\Infrastructure\GraphQL\Errors\CategoryAlreadyExists;
use GraphQL\Error\Error as GraphQLException;


final readonly class CategoryMutationResolver
{
    public function __construct() {}

    public function createCategory(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): CreateCategoryOutputDTO
    {

        $input = new CreateCategoryInputDTO(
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
