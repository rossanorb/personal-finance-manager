<?php

declare(strict_types=1);

namespace App\Application\Category\UseCase;

use App\Application\Category\DTO\CreateCategoryInputDTO;
use App\Application\Category\DTO\CreateCategoryOutputDTO;
use App\Domain\Category\Exception\CategoryAlreadyExistsException;
use App\Domain\Category\Repository\CategoryRepositoryInterface;

final readonly class CreateCategoryUseCase
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
    ) {}

    public function __invoke(CreateCategoryInputDTO $input): CreateCategoryOutputDTO
    {
        $name = trim($input->name);
        $description = $input->description !== null ? trim($input->description) : null;

        if ($this->categories->findByName($input->userId, $name, $input->type) !== null) {
            throw new CategoryAlreadyExistsException;
        }

        $category = $this->categories->create(
            userId: $input->userId,
            name: $name,
            type: $input->type,
            isFixed: $input->isFixed,
            description: $description,
            parentId: $input->parentId
        );

        return CreateCategoryOutputDTO::fromDomain($category);
    }
}
