<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Queries;

use App\Application\User\DTO\UserOutputDTO;
use App\Application\User\UseCase\FindUserByEmailUseCase;
use App\Application\User\UseCase\FindUserByIdUseCase;
use App\Application\User\UseCase\ListUsersUseCase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class UserQueryResolver
{
    public function __construct(
        private FindUserByIdUseCase $findById,
        private FindUserByEmailUseCase $findByEmail,
        private ListUsersUseCase $listUsers,
    ) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function user(mixed $root, array $args, GraphQLContext $context, ResolveInfo $resolveInfo): ?UserOutputDTO
    {
        if (isset($args['id'])) {
            return $this->findById->execute((string) $args['id']);
        }

        if (isset($args['email'])) {
            return $this->findByEmail->execute((string) $args['email']);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function users(mixed $root, array $args, GraphQLContext $context, ResolveInfo $resolveInfo): LengthAwarePaginator
    {
        $page = (int) ($args['page'] ?? 1);
        $perPage = (int) ($args['first'] ?? ListUsersUseCase::defaultPerPage());
        $name = isset($args['name']) ? (string) $args['name'] : null;

        $result = $this->listUsers->execute($name, $page, $perPage);

        return new LengthAwarePaginator(
            items: $result->items,
            total: $result->total,
            perPage: $result->perPage,
            currentPage: $result->currentPage,
            options: ['path' => Paginator::resolveCurrentPath()],
        );
    }
}
