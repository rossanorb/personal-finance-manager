<?php

declare(strict_types=1);

namespace App\Domain\User\Model;

use DateTimeImmutable;

final readonly class User
{
    public function __construct(
        private UserId $id,
        private string $name,
        private string $email,
        private ?string $password,
        private ?DateTimeImmutable $emailVerifiedAt,
        private DateTimeImmutable $createdAt,
        private DateTimeImmutable $updatedAt,
    ) {}

    public function getId(): UserId
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function getEmailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function withEmailVerifiedAt(DateTimeImmutable $verifiedAt): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            email: $this->email,
            password: $this->password,
            emailVerifiedAt: $verifiedAt,
            createdAt: $this->createdAt,
            updatedAt: $this->updatedAt,
        );
    }

    public function withPassword(string $passwordHash): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            email: $this->email,
            password: $passwordHash,
            emailVerifiedAt: $this->emailVerifiedAt,
            createdAt: $this->createdAt,
            updatedAt: $this->updatedAt,
        );
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
