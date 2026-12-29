<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use App\Application\Category\DTO\CreateCategoryInputDTO;
use App\Application\Category\DTO\CreateCategoryOutputDTO;
use App\Application\Category\UseCase\CreateCategoryUseCase;
use App\Domain\Category\Exception\CategoryAlreadyExistsException;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use App\Domain\User\Model\UserId;
use App\Infrastructure\GraphQL\Errors\CategoryAlreadyExists;
use Nuwave\Lighthouse\Exceptions\AuthenticationException;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class CategoryMutationResolver
{
    public function __construct(
        private CreateCategoryUseCase $createCategoryUseCase
    ) {}

    public function createCategory(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): CreateCategoryOutputDTO
    {
        $user = $context->user();
        if ($user === null) {
            throw new AuthenticationException;
        }

        $input = new CreateCategoryInputDTO(
            userId: new UserId((string) $user->getAuthIdentifier()),
            name: (string) $args['name'],
            type: CategoryType::fromString((string) $args['type']),
            isFixed: (bool) $args['is_fixed'],
            description: isset($args['description']) ? (string) $args['description'] : null,
            parentId: isset($args['parent_id']) ? CategoryId::fromString((string) $args['parent_id']) : null,
        );

        try {
            return ($this->createCategoryUseCase)($input);
        } catch (CategoryAlreadyExistsException) {
            throw new CategoryAlreadyExists;
        }
    }
}
