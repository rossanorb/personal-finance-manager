<?php

declare(strict_types=1);

namespace App\Application\User\UseCase;

use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class FindUserByEmailUseCase
{
    public function __construct(private UserRepositoryInterface $userRepository) {}

    public function execute(string $email): ?UserOutputDTO
    {
        if (trim($email) === '') {
            return null;
        }

        $user = $this->userRepository->findByEmail($email);

        return $user === null ? null : UserOutputDTO::fromDomain($user);
    }
}
