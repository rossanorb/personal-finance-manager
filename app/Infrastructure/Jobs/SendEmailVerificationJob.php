<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs;

use App\Application\Auth\Port\AuthTokenPolicyInterface;
use App\Application\Auth\Port\EmailVerificationTokenStoreInterface;
use App\Application\Auth\Support\TokenHasher;
use App\Domain\User\Model\UserId;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Infrastructure\Mail\EmailVerificationMail;
use DateTimeImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

final class SendEmailVerificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly string $userId) {}

    public function handle(EmailVerificationTokenStoreInterface $tokens, AuthTokenPolicyInterface $policy, UserRepositoryInterface $users): void
    {
        $user = $users->findById(UserId::fromString($this->userId));

        if ($user === null || $user->isEmailVerified()) {
            return;
        }

        $rawToken = TokenHasher::generate();
        $now = new DateTimeImmutable;

        $tokens->replaceForUser(
            userId: $user->getId(),
            tokenHash: TokenHasher::hash($rawToken),
            expiresAt: $policy->verificationTokenExpiresAt($now),
        );

        Mail::to($user->getEmail())->send(new EmailVerificationMail($user->getName(), $rawToken));
    }
}
