<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Port\TokenIssuerInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository;
use App\Infrastructure\Security\LaravelPasswordHasher;
use App\Infrastructure\Security\SanctumTokenIssuer;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(PasswordHasherInterface::class, LaravelPasswordHasher::class);
        $this->app->bind(TokenIssuerInterface::class, SanctumTokenIssuer::class);
    }
}
