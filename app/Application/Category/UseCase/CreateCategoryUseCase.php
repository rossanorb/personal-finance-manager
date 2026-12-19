<?php

declare(strict_types=1);

namespace App\Application\Category\UseCase;

use App\Application\Category\DTO\CreateCategoryInputDTO;
use App\Application\Category\DTO\CreateCategoryOutputDTO;

final readonly class CreateCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    public function __invoke(CreateCategoryInputDTO $input): CreateCategoryOutputDTO
    {
        if ($this->categories->findByName($input->name) !== null) {
            throw new CategoryAlreadyExistsException;
        }

        $category = $this->categories->create(
            name: trim($input->name),
            type: $input->type,
            is_fixed: $input->isFixed,
            description: trim($input->description),
        );

        return CategoryOutputDTO::fromDomain($category);
    }
}