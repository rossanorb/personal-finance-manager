<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCase;

use App\Application\Auth\DTO\RegisterUserInputDTO;
use App\Application\Auth\Port\AuthEmailDispatcherInterface;
use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Support\EmailNormalizer;
use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Exception\EmailAlreadyExistsException;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class RegisterUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private AuthEmailDispatcherInterface $emails,
    ) {}

    public function __invoke(RegisterUserInputDTO $input): UserOutputDTO
    {
        $email = EmailNormalizer::normalize($input->email);

        if ($this->users->findByEmail($email) !== null) {
            throw new EmailAlreadyExistsException;
        }

        $user = $this->users->create(
            name: trim($input->name),
            email: $email,
            passwordHash: $this->hasher->hash($input->password),
        );

        $this->emails->dispatchVerificationEmail($user->getId());

        return UserOutputDTO::fromDomain($user);
    }
}
