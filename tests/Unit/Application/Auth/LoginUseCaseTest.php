<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\DTO\LoginInputDTO;
use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Port\TokenIssuerInterface;
use App\Application\Auth\UseCase\LoginUseCase;
use App\Domain\User\Exception\EmailNotVerifiedException;
use App\Domain\User\Exception\InvalidCredentialsException;
use App\Domain\User\Model\User;
use App\Domain\User\Model\UserId;
use App\Domain\User\Repository\UserRepositoryInterface;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class LoginUseCaseTest extends TestCase
{
    public function test_it_returns_a_token_and_user_for_valid_credentials(): void
    {
        $user = $this->user('alice@example.com', 'hashed-password');
        $useCase = new LoginUseCase(
            $this->repository($user),
            $this->hasher(valid: true),
            $this->tokens('token-123'),
        );

        $output = $useCase(new LoginInputDTO(' ALICE@example.com ', 'secret', 'web'));

        $this->assertSame('token-123', $output->accessToken);
        $this->assertSame('alice@example.com', $output->user->email);
    }

    public function test_it_throws_when_the_user_does_not_exist(): void
    {
        $useCase = new LoginUseCase(
            $this->repository(null),
            $this->hasher(valid: false),
            $this->tokens('token'),
        );

        $this->expectException(InvalidCredentialsException::class);

        $useCase(new LoginInputDTO('missing@example.com', 'secret'));
    }

    public function test_it_throws_when_the_password_is_invalid(): void
    {
        $user = $this->user('alice@example.com', 'hashed-password');
        $useCase = new LoginUseCase(
            $this->repository($user),
            $this->hasher(valid: false),
            $this->tokens('token'),
        );

        $this->expectException(InvalidCredentialsException::class);

        $useCase(new LoginInputDTO('alice@example.com', 'wrong'));
    }

    public function test_it_throws_when_the_stored_password_is_missing(): void
    {
        $user = $this->user('alice@example.com', null);
        $useCase = new LoginUseCase(
            $this->repository($user),
            $this->hasher(valid: true),
            $this->tokens('token'),
        );

        $this->expectException(InvalidCredentialsException::class);

        $useCase(new LoginInputDTO('alice@example.com', 'secret'));
    }

    public function test_it_rejects_an_unverified_user_with_valid_credentials(): void
    {
        $user = $this->user('alice@example.com', 'hashed-password', verified: false);
        $useCase = new LoginUseCase(
            $this->repository($user),
            $this->hasher(valid: true),
            $this->tokens('token'),
        );

        $this->expectException(EmailNotVerifiedException::class);

        $useCase(new LoginInputDTO('alice@example.com', 'secret'));
    }

    private function user(string $email, ?string $password, bool $verified = true): User
    {
        return new User(
            id: UserId::fromString('1'),
            name: 'Alice',
            email: $email,
            password: $password,
            emailVerifiedAt: $verified ? new DateTimeImmutable : null,
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );
    }

    private function repository(?User $user): UserRepositoryInterface
    {
        return new class($user) implements UserRepositoryInterface
        {
            public function __construct(private readonly ?User $user) {}

            public function findById(UserId $id): ?User
            {
                return $this->user;
            }

            public function findByEmail(string $email): ?User
            {
                return $this->user?->getEmail() === $email ? $this->user : null;
            }

            public function create(string $name, string $email, string $passwordHash): User
            {
                throw new \LogicException('Not used in this test double.');
            }

            public function save(User $user): User
            {
                return $user;
            }
        };
    }

    private function hasher(bool $valid): PasswordHasherInterface
    {
        return new class($valid) implements PasswordHasherInterface
        {
            public function __construct(private readonly bool $valid) {}

            public function hash(string $plainPassword): string
            {
                return 'hashed-'.$plainPassword;
            }

            public function verify(string $plainPassword, string $passwordHash): bool
            {
                return $this->valid;
            }
        };
    }

    private function tokens(string $token): TokenIssuerInterface
    {
        return new class($token) implements TokenIssuerInterface
        {
            public function __construct(private readonly string $token) {}

            public function issueToken(UserId $userId, string $deviceName): string
            {
                return $this->token;
            }
        };
    }
}
