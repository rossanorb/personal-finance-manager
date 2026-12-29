<?php

declare(strict_types=1);

namespace App\Application\Category\DTO;

use App\Domain\Category\Model\Category;
use DateTimeImmutable;

final readonly class CreateCategoryOutputDTO
{
    public function __construct(
        public string $id,
        public ?string $parentId,
        public string $type,
        public bool $isFixed,
        public string $name,
        public ?string $description,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {}

    public static function fromDomain(Category $category): self
    {
        return new self(
            id: $category->getId()->getValue(),
            parentId: $category->getParentId()?->getValue(),
            type: $category->type()->getValue(),
            isFixed: $category->isFixed(),
            name: $category->getName(),
            description: $category->getDescription(),
            createdAt: $category->getCreatedAt(),
            updatedAt: $category->getUpdatedAt(),
        );
    }
}
