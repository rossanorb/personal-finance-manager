<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCase;

use App\Application\Auth\DTO\ConfirmEmailInputDTO;
use App\Application\Auth\Port\EmailVerificationTokenStoreInterface;
use App\Application\Auth\Support\TokenHasher;
use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Exception\InvalidVerificationTokenException;
use App\Domain\User\Repository\UserRepositoryInterface;
use DateTimeImmutable;

final readonly class ConfirmEmailUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private EmailVerificationTokenStoreInterface $tokens,
    ) {}

    public function __invoke(ConfirmEmailInputDTO $input): UserOutputDTO
    {
        $now = new DateTimeImmutable;
        $tokenHash = TokenHasher::hash($input->token);

        $userId = $this->tokens->findUserIdByValidHash($tokenHash, $now);

        if ($userId === null) {
            throw new InvalidVerificationTokenException;
        }

        $user = $this->users->findById($userId);

        if ($user === null || $user->isEmailVerified()) {
            throw new InvalidVerificationTokenException;
        }

        $saved = $this->users->save($user->withEmailVerifiedAt($now));
        $this->tokens->markConsumed($tokenHash, $now);

        return UserOutputDTO::fromDomain($saved);
    }
}
