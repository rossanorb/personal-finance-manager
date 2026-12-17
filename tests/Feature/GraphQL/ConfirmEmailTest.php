<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use App\Infrastructure\Mail\EmailVerificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class ConfirmEmailTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_it_requires_email_confirmation_before_login_and_confirms_email(): void
    {
        Mail::fake();

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                register(name: "Alice", email: "alice@example.com", password: "secret-password") {
                    id
                }
            }
        ')->assertJsonPath('data.register.id', '1');

        $token = null;
        Mail::assertSent(EmailVerificationMail::class, function (EmailVerificationMail $mail) use (&$token): bool {
            $token = $mail->token;

            return $mail->hasTo('alice@example.com');
        });

        $this->assertIsString($token);
        $this->assertSame(64, strlen($token));

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "secret-password") {
                    access_token
                }
            }
        ')->assertJsonPath('errors.0.extensions.code', 'EMAIL_NOT_VERIFIED');
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Confirm($token: String!) {
                confirmEmail(token: $token) {
                    id
                    email
                    email_verified_at
                }
            }
        ', ['token' => $token])
            ->assertJsonPath('data.confirmEmail.email', 'alice@example.com')
            ->assertJsonPath('data.confirmEmail.email_verified_at', fn ($value): bool => $value !== null);

        $this->assertDatabaseHas('email_verification_tokens', [
            'user_id' => 1,
            'token' => hash('sha256', $token),
        ]);
        $this->assertNotNull(DB::table('email_verification_tokens')->value('consumed_at'));

        $this->graphQL(/** @lang GraphQL */ '
            mutation Confirm($token: String!) {
                confirmEmail(token: $token) {
                    id
                }
            }
        ', ['token' => $token])
            ->assertJsonPath('errors.0.extensions.code', 'INVALID_VERIFICATION_TOKEN');

        $login = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "secret-password") {
                    access_token
                    user {
                        id
                        email
                    }
                }
            }
        ');

        $login->assertJsonPath('data.login.user.email', 'alice@example.com');
        $this->assertNotSame('', $login->json('data.login.access_token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_it_rejects_wrong_password_for_an_unverified_user_with_invalid_credentials(): void
    {
        UserModel::factory()->unverified()->create([
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "wrong-password") {
                    access_token
                }
            }
        ')->assertJsonPath('errors.0.extensions.code', 'INVALID_CREDENTIALS');
    }

    public function test_it_rejects_an_expired_verification_token(): void
    {
        $user = UserModel::factory()->unverified()->create(['email' => 'alice@example.com']);
        $token = 'expired-token';

        DB::table('email_verification_tokens')->insert([
            'user_id' => $user->id,
            'token' => hash('sha256', $token),
            'expires_at' => now()->subMinute(),
            'consumed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Confirm($token: String!) {
                confirmEmail(token: $token) {
                    id
                }
            }
        ', ['token' => $token])
            ->assertJsonPath('errors.0.extensions.code', 'INVALID_VERIFICATION_TOKEN');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email_verified_at' => null,
        ]);
    }

    public function test_it_rejects_confirmation_for_an_already_verified_user(): void
    {
        $user = UserModel::factory()->create(['email' => 'alice@example.com']);
        $token = 'already-verified-token';

        DB::table('email_verification_tokens')->insert([
            'user_id' => $user->id,
            'token' => hash('sha256', $token),
            'expires_at' => now()->addHour(),
            'consumed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->graphQL(/** @lang GraphQL */ '
            mutation Confirm($token: String!) {
                confirmEmail(token: $token) {
                    id
                }
            }
        ', ['token' => $token])
            ->assertJsonPath('errors.0.extensions.code', 'INVALID_VERIFICATION_TOKEN');
    }
}
