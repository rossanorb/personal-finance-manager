<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

final readonly class UserPageOutputDTO
{
    /**
     * @param  list<UserOutputDTO>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $currentPage,
    ) {}
}
