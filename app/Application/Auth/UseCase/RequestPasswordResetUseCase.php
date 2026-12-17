<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCase;

use App\Application\Auth\DTO\RequestPasswordResetInputDTO;
use App\Application\Auth\Port\AuthEmailDispatcherInterface;
use App\Application\Auth\Support\EmailNormalizer;
use App\Domain\User\Repository\UserRepositoryInterface;

final readonly class RequestPasswordResetUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AuthEmailDispatcherInterface $emails,
    ) {}

    public function __invoke(RequestPasswordResetInputDTO $input): void
    {
        $email = EmailNormalizer::normalize($input->email);

        if ($this->users->findByEmail($email) === null) {
            return;
        }

        $this->emails->dispatchPasswordResetEmail($email);
    }
}
