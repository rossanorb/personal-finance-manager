<?php

declare(strict_types=1);

namespace App\Infrastructure\Database\Eloquent\Repositories;

use App\Domain\User\Model\User as DomainUser;
use App\Domain\User\Model\UserId;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Eloquent\UserModel;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(UserId $id): ?DomainUser
    {
        $user = UserModel::query()->find($id->getValue());

        return $user === null ? null : $this->toDomain($user);
    }

    public function findByEmail(string $email): ?DomainUser
    {
        $user = UserModel::query()->where('email', $email)->first();

        return $user === null ? null : $this->toDomain($user);
    }

    /**
     * @return list<DomainUser>
     */
    public function search(?string $name, int $limit, int $offset): array
    {
        $query = UserModel::query();
        $this->applyNameFilter($query, $name);

        return $query
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (UserModel $user): DomainUser => $this->toDomain($user))
            ->all();
    }

    public function count(?string $name): int
    {
        $query = UserModel::query();
        $this->applyNameFilter($query, $name);

        return $query->count();
    }

    /**
     * @param  Builder<UserModel>  $query
     */
    private function applyNameFilter(Builder $query, ?string $name): void
    {
        if ($name !== null && $name !== '') {
            $query->where('name', 'like', $name);
        }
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
