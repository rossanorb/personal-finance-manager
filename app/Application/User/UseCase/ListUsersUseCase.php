<?php

declare(strict_types=1);

namespace App\Application\User\UseCase;

use App\Application\User\DTO\UserOutputDTO;
use App\Application\User\DTO\UserPageOutputDTO;
use App\Domain\User\Model\User;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class ListUsersUseCase
{
    private const int DEFAULT_PER_PAGE = 10;

    private const int MAX_PER_PAGE = 100;

    public function __construct(private UserRepositoryInterface $userRepository) {}

    public function execute(?string $name, int $page, int $perPage): UserPageOutputDTO
    {
        $page = max(1, $page);
        $perPage = min(max(1, $perPage), self::MAX_PER_PAGE);
        $name = $name === '' ? null : $name;

        $total = $this->userRepository->count($name);
        $users = $this->userRepository->search($name, $perPage, ($page - 1) * $perPage);

        return new UserPageOutputDTO(
            items: array_map(
                static fn (User $user): UserOutputDTO => UserOutputDTO::fromDomain($user),
                $users,
            ),
            total: $total,
            perPage: $perPage,
            currentPage: $page,
        );
    }

    public static function defaultPerPage(): int
    {
        return self::DEFAULT_PER_PAGE;
    }
}
