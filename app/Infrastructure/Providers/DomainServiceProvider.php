<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
    }
}
