<?php

declare(strict_types=1);

namespace App\Domain\Category\Repository;

use App\Domain\Category\Model\Category;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;

interface CategoryRepositoryInterface
{
    public function findById(CategoryId $id): ?Category;

    public function findByUserAndTypeAndName(int $userId, string $type, string $name): ?Category;

    public function create(Category $category): CategoryId;

    public function save(Category $category): Category;
}