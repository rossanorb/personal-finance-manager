<?php

declare(strict_types=1);

namespace App\Domain\Category\Model;

final readonly class Category
{
    public function __construct(
        private CategoryId $id,
        private CategoryId|null $parentId,
        private CategoryType $type,
        private bool $isFixed,
        private string $name,
        private ?string $description,
        private bool $isActive,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $updatedAt,
    ) {}

    public function getId(): CategoryId
    {
        return $this->id;
    }

    public function getParentId(): ?CategoryId
    {
        return $this->parentId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function type(): CategoryType
    {
        return $this->type;
    }

    public function isFixed(): bool
    {
        return $this->isFixed;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
