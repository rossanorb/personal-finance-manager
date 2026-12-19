<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_it_authenticates_a_user_and_returns_a_token(): void
    {
        $user = UserModel::factory()->create([
            'name' => 'Alice Smith',
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation Login($email: String!, $password: String!, $device: String) {
                login(email: $email, password: $password, device: $device) {
                    access_token
                    user {
                        id
                        name
                        email
                    }
                }
            }
        ', [
            'email' => 'alice@example.com',
            'password' => 'secret-password',
            'device' => 'phpunit',
        ]);

        $response->assertJsonPath('data.login.user.id', (string) $user->id);
        $response->assertJsonPath('data.login.user.name', 'Alice Smith');
        $response->assertJsonPath('data.login.user.email', 'alice@example.com');

        $token = $response->json('data.login.access_token');
        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => UserModel::class,
            'name' => 'phpunit',
        ]);
    }

    public function test_it_establishes_a_web_session_for_stateful_requests(): void
    {
        config(['sanctum.stateful' => ['localhost:5173']]);

        $user = UserModel::factory()->create([
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation Login($email: String!, $password: String!) {
                login(email: $email, password: $password) {
                    access_token
                    user {
                        id
                    }
                }
            }
        ', [
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ], [], [
            'Origin' => 'http://localhost:5173',
        ]);

        $response->assertJsonPath('data.login.user.id', (string) $user->id);
        $this->assertIsString($response->json('data.login.access_token'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_it_rejects_an_invalid_password(): void
    {
        UserModel::factory()->create([
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "wrong-password") {
                    access_token
                }
            }
        ');

        $response->assertJsonPath('errors.0.extensions.code', 'INVALID_CREDENTIALS');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_it_rejects_an_unknown_email(): void
    {
        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "missing@example.com", password: "whatever") {
                    access_token
                }
            }
        ');

        $response->assertJsonPath('errors.0.extensions.code', 'INVALID_CREDENTIALS');
    }

    public function test_it_rejects_an_unverified_user(): void
    {
        UserModel::factory()->unverified()->create([
            'email' => 'alice@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                login(email: "alice@example.com", password: "secret-password") {
                    access_token
                }
            }
        ');

        $response->assertJsonPath('errors.0.extensions.code', 'EMAIL_NOT_VERIFIED');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
