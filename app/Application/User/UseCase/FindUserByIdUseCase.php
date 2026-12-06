<?php

declare(strict_types=1);

namespace App\Application\User\UseCase;

use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Model\UserId;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class FindUserByIdUseCase
{
    public function __construct(private UserRepositoryInterface $userRepository) {}

    public function execute(string $id): ?UserOutputDTO
    {
        if (trim($id) === '') {
            return null;
        }

        $user = $this->userRepository->findById(UserId::fromString($id));

        return $user === null ? null : UserOutputDTO::fromDomain($user);
    }
}
