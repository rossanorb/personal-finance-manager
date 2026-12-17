<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs;

use App\Application\Auth\Port\PasswordResetTokenStoreInterface;
use App\Application\Auth\Support\TokenHasher;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Mail\ResetPasswordMail;
use DateTimeImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

final class SendPasswordResetEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly string $email) {}

    public function handle(PasswordResetTokenStoreInterface $tokens, UserRepositoryInterface $users): void
    {
        $user = $users->findByEmail($this->email);

        if ($user === null) {
            return;
        }

        $rawToken = TokenHasher::generate();

        $tokens->replaceForEmail(
            email: $this->email,
            tokenHash: TokenHasher::hash($rawToken),
            createdAt: new DateTimeImmutable,
        );

        Mail::to($user->getEmail())->send(new ResetPasswordMail($user->getName(), $rawToken));
    }
}
