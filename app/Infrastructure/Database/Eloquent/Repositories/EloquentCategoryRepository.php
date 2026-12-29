<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent\Repositories;

use App\Domain\Category\Exception\CategoryAlreadyExistsException;
use App\Domain\Category\Model\Category;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use App\Domain\Category\Repository\CategoryRepositoryInterface;
use App\Domain\User\Model\UserId;
use App\Infrastructure\Database\Eloquent\CategoryModel;
use Illuminate\Database\UniqueConstraintViolationException;

final class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findByName(UserId $userId, string $name, CategoryType $type): ?Category
    {
        $category = CategoryModel::query()
            ->where('user_id', $userId->getValue())
            ->where('type', $type->getValue())
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($name))])
            ->first();

        return $category?->toDomain();
    }

    public function create(
        UserId $userId,
        string $name,
        CategoryType $type,
        bool $isFixed,
        ?string $description,
        ?CategoryId $parentId
    ): Category {
        try {
            $category = CategoryModel::query()->create([
                'user_id' => $userId->getValue(),
                'parent_id' => $parentId?->getValue(),
                'type' => $type->getValue(),
                'is_fixed' => $isFixed,
                'name' => $name,
                'description' => $description,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new CategoryAlreadyExistsException;
        }

        return $category->refresh()->toDomain();
    }
}
