<?php

declare(strict_types=1);

namespace App\Application\Category\DTO;

use App\Domain\Category\Model\CategoryId;
use App\Domain\Category\Model\CategoryType;
use App\Domain\User\Model\UserId;

final readonly class CreateCategoryInputDTO
{
    public function __construct(
        public UserId $userId,
        public string $name,
        public CategoryType $type,
        public bool $isFixed,
        public ?string $description,
        public ?CategoryId $parentId
    ) {}
}
