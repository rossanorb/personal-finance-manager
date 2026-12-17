<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs;

use App\Application\Auth\Port\AuthEmailDispatcherInterface;
use App\Domain\User\Model\UserId;
use Illuminate\Support\Facades\Log;
use Throwable;

final class QueuedAuthEmailDispatcher implements AuthEmailDispatcherInterface
{
    public function dispatchVerificationEmail(UserId $userId): void
    {
        try {
            SendEmailVerificationJob::dispatch($userId->getValue());
        } catch (Throwable $exception) {
            Log::error('Failed to dispatch email verification job.', [
                'userId' => $userId->getValue(),
                'exception' => $exception,
            ]);
        }
    }

    public function dispatchPasswordResetEmail(string $email): void
    {
        try {
            SendPasswordResetEmailJob::dispatch($email);
        } catch (Throwable $exception) {
            Log::error('Failed to dispatch password reset email job.', [
                'email' => $email,
                'exception' => $exception,
            ]);
        }
    }
}
