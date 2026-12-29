<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Queries;

use App\Application\Category\DTO\ListCategoriesOutputDTO;
use App\Domain\Category\Model\Category;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use DateTimeImmutable;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;
use Nuwave\Lighthouse\Execution\ResolveInfo;


final readonly class CategoryQueryResolver
{
    public function __construct() {}

    public function categories(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): array
    {
        
        $categories = [
            new Category(
                id: CategoryId::fromString('cat-income-001'),
                parentId: null,
                type: CategoryType::fromString('INCOME'),
                isFixed: false,
                name: 'Salário',
                description: 'Rendimento mensal',
                createdAt: new DateTimeImmutable('2026-01-01 10:00:00'),
                updatedAt: new DateTimeImmutable('2026-01-01 10:00:00'),
            ),
            new Category(
                id: CategoryId::fromString('cat-expense-002'),
                parentId: null,
                type: CategoryType::fromString('EXPENSE'),
                isFixed: true,
                name: 'Aluguel',
                description: 'Moradia',
                createdAt: new DateTimeImmutable('2026-01-02 12:00:00'),
                updatedAt: new DateTimeImmutable('2026-01-02 12:00:00'),
            ),
        ];
         

        return ListCategoriesOutputDTO::fromDomain($categories)->categories;
    }

}