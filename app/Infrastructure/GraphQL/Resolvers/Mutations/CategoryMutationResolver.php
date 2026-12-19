<?php
declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;
use App\Application\Category\DTO\CreateCategoryDTO;
use App\Domain\Category\Exception\CategoryAlreadyExistsException;
use App\Infrastructure\GraphQL\Errors\CategoryAlreadyExists;
use GraphQL\Error\Error as GraphQLException;


final readonly class CategoryMutationResolver {
    public function __construct(){}

    public function createCategory(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info) {
        $input = new CreateCategoryDTO(
            name:(string) $args['name'],
            type: (string) $args['type'],
            is_fixed: (string) $args['is_fixed'],
            description: (string) $args['description']
        );

        try {
            return  [
                'name' => $input->name
            ];
        } catch (GraphQLException $e) {
            throw new CategoryAlreadyExists;
        }        
    }

}