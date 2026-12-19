<?php

declare(strict_types=1);

namespace App\Application\Category\DTO;

final readonly class CreateCategoryDTO
{
    public function __construct(
        public string $name,
        public string $type,
        public string $is_fixed,
        public string $description,
    ){}
}