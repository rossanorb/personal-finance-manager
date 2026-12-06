<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

use App\Domain\User\Model\User;
use DateTimeImmutable;

final readonly class UserOutputDTO
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public ?DateTimeImmutable $emailVerifiedAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {}

    public static function fromDomain(User $user): self
    {
        return new self(
            id: $user->getId()->getValue(),
            name: $user->getName(),
            email: $user->getEmail(),
            emailVerifiedAt: $user->getEmailVerifiedAt(),
            createdAt: $user->getCreatedAt(),
            updatedAt: $user->getUpdatedAt(),
        );
    }
}
