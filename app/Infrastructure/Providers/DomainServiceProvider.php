<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Application\Auth\Port\AuthEmailDispatcherInterface;
use App\Application\Auth\Port\AuthTokenPolicyInterface;
use App\Application\Auth\Port\EmailVerificationTokenStoreInterface;
use App\Application\Auth\Port\PasswordHasherInterface;
use App\Application\Auth\Port\PasswordResetTokenStoreInterface;
use App\Application\Auth\Port\SessionAuthenticatorInterface;
use App\Application\Auth\Port\TokenIssuerInterface;
use App\Domain\Category\Repository\CategoryRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentCategoryRepository;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentEmailVerificationTokenStore;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentPasswordResetTokenStore;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository;
use App\Infrastructure\Jobs\QueuedAuthEmailDispatcher;
use App\Infrastructure\Security\LaravelAuthTokenPolicy;
use App\Infrastructure\Security\LaravelPasswordHasher;
use App\Infrastructure\Security\LaravelSessionAuthenticator;
use App\Infrastructure\Security\SanctumTokenIssuer;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(EmailVerificationTokenStoreInterface::class, EloquentEmailVerificationTokenStore::class);
        $this->app->bind(PasswordResetTokenStoreInterface::class, EloquentPasswordResetTokenStore::class);
        $this->app->bind(AuthEmailDispatcherInterface::class, QueuedAuthEmailDispatcher::class);
        $this->app->bind(AuthTokenPolicyInterface::class, LaravelAuthTokenPolicy::class);
        $this->app->bind(PasswordHasherInterface::class, LaravelPasswordHasher::class);
        $this->app->bind(SessionAuthenticatorInterface::class, LaravelSessionAuthenticator::class);
        $this->app->bind(TokenIssuerInterface::class, SanctumTokenIssuer::class);
        $this->app->bind(CategoryRepositoryInterface::class, EloquentCategoryRepository::class);
    }
}
