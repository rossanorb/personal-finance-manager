<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCase;

use App\Application\Auth\DTO\ResetPasswordInputDTO;
use App\Application\Auth\Port\AuthTokenPolicyInterface;
use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Port\PasswordResetTokenStoreInterface;
use App\Application\Auth\Support\EmailNormalizer;
use App\Application\Auth\Support\TokenHasher;
use App\Domain\User\Exception\InvalidPasswordResetTokenException;
use App\Domain\User\Repository\UserRepositoryInterface;
use DateTimeImmutable;

final readonly class ResetPasswordUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordResetTokenStoreInterface $tokens,
        private PasswordHasherInterface $hasher,
        private AuthTokenPolicyInterface $policy,
    ) {}

    public function __invoke(ResetPasswordInputDTO $input): void
    {
        $email = EmailNormalizer::normalize($input->email);
        $now = new DateTimeImmutable;

        $record = $this->tokens->findByEmail($email);

        if (
            $record === null
            || $record->createdAt === null
            || ! hash_equals($record->tokenHash, TokenHasher::hash($input->token))
            || $this->policy->isPasswordResetTokenExpired($record->createdAt, $now)
        ) {
            throw new InvalidPasswordResetTokenException;
        }

        $user = $this->users->findByEmail($email);

        if ($user === null) {
            throw new InvalidPasswordResetTokenException;
        }

        $this->users->save($user->withPassword($this->hasher->hash($input->password)));
        $this->tokens->deleteForEmail($email);
    }
}
