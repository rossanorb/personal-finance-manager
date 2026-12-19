<?php

declare(strict_types=1);

namespace App\Application\Category\DTO;

final readonly class CreateCategoryOutputDTO
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $isFixed,
        public string $description,
    ){}
}