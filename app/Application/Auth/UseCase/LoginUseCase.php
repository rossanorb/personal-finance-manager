<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCase;

use App\Application\Auth\DTO\AuthOutputDTO;
use App\Application\Auth\DTO\LoginInputDTO;
use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Port\TokenIssuerInterface;
use App\Application\Auth\Support\EmailNormalizer;
use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Exception\EmailNotVerifiedException;
use App\Domain\User\Exception\InvalidCredentialsException;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class LoginUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $hasher,
        private TokenIssuerInterface $tokens,
    ) {}

    public function __invoke(LoginInputDTO $input): AuthOutputDTO
    {
        $user = $this->users->findByEmail(EmailNormalizer::normalize($input->email));

        $passwordHash = $user?->getPassword();

        if ($user === null || $passwordHash === null || ! $this->hasher->verify($input->password, $passwordHash)) {
            throw new InvalidCredentialsException;
        }

        if (! $user->isEmailVerified()) {
            throw new EmailNotVerifiedException;
        }

        $token = $this->tokens->issueToken($user->getId(), $input->device);

        return new AuthOutputDTO($token, UserOutputDTO::fromDomain($user));
    }
}
