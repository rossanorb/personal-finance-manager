<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent;

use App\Domain\Category\Model\Category;
use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'type', 'name', 'is_fixed', 'parent_id', 'description'])]
class CategoryModel extends Model
{
    protected $table = 'categories';

    protected $casts = [
        'user_id' => 'integer',
        'parent_id' => 'integer',
        'type' => 'string',
        'is_fixed' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $visible = [
        'id', 'user_id', 'type', 'name', 'is_fixed', 'parent_id',
        'description', 'created_at', 'updated_at',
    ];

    public function getId(): string
    {
        return (string) $this->getKey();
    }

    public function getUserId(): int
    {
        return (int) $this->user_id;
    }

    public function getName(): string
    {
        return (string) $this->name;
    }

    public function getType(): CategoryType
    {
        return CategoryType::fromString((string) $this->type);
    }

    public function getIsFixed(): bool
    {
        return (bool) $this->is_fixed;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getParentId(): ?CategoryId
    {
        if ($this->parent_id === null) {
            return null;
        }

        return CategoryId::fromString((string) $this->parent_id);
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->created_at instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($this->created_at)
            : new \DateTimeImmutable;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updated_at instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($this->updated_at)
            : new \DateTimeImmutable;
    }

    public function toDomain(): Category
    {
        return new Category(
            id: CategoryId::fromString((string) $this->getKey()),
            parentId: $this->getParentId(),
            type: $this->getType(),
            isFixed: $this->getIsFixed(),
            name: $this->getName(),
            description: $this->getDescription(),
            createdAt: $this->getCreatedAt(),
            updatedAt: $this->getUpdatedAt(),
        );
    }
}
