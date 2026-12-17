<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent\Repositories;

use App\Domain\User\Exception\EmailAlreadyExistsException;
use App\Domain\User\Model\User as DomainUser;
use App\Domain\User\Model\UserId;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Eloquent\UserModel;
use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(UserId $id): ?DomainUser
    {
        $user = UserModel::query()->find($id->getValue());

        return $user === null ? null : $this->toDomain($user);
    }

    public function findByEmail(string $email): ?DomainUser
    {
        $user = UserModel::query()
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])
            ->first();

        return $user === null ? null : $this->toDomain($user);
    }

    public function create(string $name, string $email, string $passwordHash): DomainUser
    {
        try {
            $user = UserModel::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $passwordHash,
                'email_verified_at' => null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new EmailAlreadyExistsException;
        }

        return $this->toDomain($user->refresh());
    }

    public function save(DomainUser $user): DomainUser
    {
        $model = UserModel::query()->findOrFail($user->getId()->getValue());

        $model->name = $user->getName();
        $model->email = $user->getEmail();

        if ($user->getPassword() !== null) {
            $model->password = $user->getPassword();
        }

        $model->email_verified_at = $user->getEmailVerifiedAt();
        $model->save();

        return $this->toDomain($model->refresh());
    }

    private function toDomain(UserModel $user): DomainUser
    {
        return new DomainUser(
            id: UserId::fromString((string) $user->getKey()),
            name: (string) $user->name,
            email: (string) $user->email,
            password: $user->password === null ? null : (string) $user->password,
            emailVerifiedAt: $user->email_verified_at?->toDateTimeImmutable(),
            createdAt: $user->created_at?->toDateTimeImmutable() ?? new DateTimeImmutable,
            updatedAt: $user->updated_at?->toDateTimeImmutable() ?? new DateTimeImmutable,
        );
    }
}
