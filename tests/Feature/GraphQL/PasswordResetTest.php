<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use App\Infrastructure\Jobs\SendPasswordResetEmailJob;
use App\Infrastructure\Mail\ResetPasswordMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class PasswordResetTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_it_sends_a_reset_email_and_updates_the_password(): void
    {
        Mail::fake();
        $user = UserModel::factory()->create([
            'email' => 'alice@example.com',
            'password' => 'old-password',
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                requestPasswordReset(email: "alice@example.com")
            }
        ')->assertJsonPath('data.requestPasswordReset', true);

        $token = null;
        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$token): bool {
            $token = $mail->token;

            return $mail->hasTo('alice@example.com');
        });

        $this->assertIsString($token);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'alice@example.com',
            'token' => hash('sha256', $token),
        ]);
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'alice@example.com',
            'token' => $token,
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Reset($email: String!, $token: String!, $password: String!) {
                resetPassword(email: $email, token: $token, password: $password)
            }
        ', [
            'email' => 'alice@example.com',
            'token' => $token,
            'password' => 'new-password',
        ])->assertJsonPath('data.resetPassword', true);

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertFalse(Hash::check('old-password', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'alice@example.com']);

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "old-password") {
                    access_token
                }
            }
        ')->assertJsonPath('errors.0.extensions.code', 'INVALID_CREDENTIALS');

        $login = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "new-password") {
                    access_token
                }
            }
        ');
        $login->assertJsonStructure(['data' => ['login' => ['access_token']]]);
        $this->assertNotSame('', $login->json('data.login.access_token'));
    }

    public function test_unknown_email_returns_generic_success_without_dispatching_a_job(): void
    {
        Queue::fake();
        Mail::fake();

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                requestPasswordReset(email: "missing@example.com")
            }
        ')->assertJsonPath('data.requestPasswordReset', true);

        Queue::assertNothingPushed();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_it_dispatches_a_reset_job_only_for_existing_users(): void
    {
        Queue::fake();
        UserModel::factory()->create(['email' => 'alice@example.com']);

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                requestPasswordReset(email: "alice@example.com")
            }
        ')->assertJsonPath('data.requestPasswordReset', true);

        Queue::assertPushed(SendPasswordResetEmailJob::class, 1);
    }

    public function test_it_rejects_an_invalid_reused_or_expired_reset_token(): void
    {
        Mail::fake();
        $user = UserModel::factory()->create([
            'email' => 'alice@example.com',
            'password' => 'old-password',
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                requestPasswordReset(email: "alice@example.com")
            }
        ')->assertJsonPath('data.requestPasswordReset', true);

        $token = null;
        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$token): bool {
            $token = $mail->token;

            return true;
        });

        $this->graphQL(/** @lang GraphQL */ '
            mutation Reset($email: String!, $token: String!, $password: String!) {
                resetPassword(email: $email, token: $token, password: $password)
            }
        ', [
            'email' => 'alice@example.com',
            'token' => $token,
            'password' => 'new-password',
        ])->assertJsonPath('data.resetPassword', true);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Reset($email: String!, $token: String!, $password: String!) {
                resetPassword(email: $email, token: $token, password: $password)
            }
        ', [
            'email' => 'alice@example.com',
            'token' => $token,
            'password' => 'another-password',
        ])->assertJsonPath('errors.0.extensions.code', 'INVALID_PASSWORD_RESET_TOKEN');

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                requestPasswordReset(email: "alice@example.com")
            }
        ')->assertJsonPath('data.requestPasswordReset', true);

        $sentMails = Mail::sent(ResetPasswordMail::class);
        $expiredToken = $sentMails->last()->token;

        DB::table('password_reset_tokens')
            ->where('email', 'alice@example.com')
            ->update(['created_at' => now()->subHours(2)]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Reset($email: String!, $token: String!, $password: String!) {
                resetPassword(email: $email, token: $token, password: $password)
            }
        ', [
            'email' => 'alice@example.com',
            'token' => $expiredToken,
            'password' => 'expired-token-password',
        ])->assertJsonPath('errors.0.extensions.code', 'INVALID_PASSWORD_RESET_TOKEN');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
    }
}
