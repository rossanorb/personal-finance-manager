<?php

declare(strict_types=1);

namespace App\Domain\Category\Repository;

use App\Domain\Category\Model\Category;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use App\Domain\User\Model\UserId;

interface CategoryRepositoryInterface
{
    public function findByName(UserId $userId, string $name, CategoryType $type): ?Category;

    public function create(
        UserId $userId,
        string $name,
        CategoryType $type,
        bool $isFixed,
        ?string $description,
        ?CategoryId $parentId
    ): Category;
}
