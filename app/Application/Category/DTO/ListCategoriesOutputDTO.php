<?php

declare(strict_types=1);

namespace App\Application\Category\DTO;

use App\Domain\Category\Model\Category;

final readonly class ListCategoriesOutputDTO
{
    public function __construct(
        public array $categories = [],
    ) {}

    public static function fromDomain(array $categories): self
    {
        return new self(categories: array_map(fn(Category $category) => CategoryOutputDTO::fromDomain($category), $categories));
    }
}