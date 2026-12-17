<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use App\Infrastructure\Jobs\SendEmailVerificationJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class RegisterTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_it_registers_a_user_and_dispatches_verification_job(): void
    {
        Queue::fake();

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation Register($name: String!, $email: String!, $password: String!) {
                register(name: $name, email: $email, password: $password) {
                    id
                    name
                    email
                    email_verified_at
                }
            }
        ', [
            'name' => 'Visitor',
            'email' => 'Visitor@Example.com',
            'password' => 'secret-password',
        ]);

        $response->assertJsonPath('data.register.name', 'Visitor');
        $response->assertJsonPath('data.register.email', 'visitor@example.com');
        $response->assertJsonPath('data.register.email_verified_at', null);
        $response->assertJsonMissingPath('data.register.access_token');

        $user = UserModel::query()->where('email', 'visitor@example.com')->firstOrFail();

        $this->assertSame((string) $user->id, $response->json('data.register.id'));
        $this->assertSame('Visitor', $user->name);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $user->password));

        Queue::assertPushed(
            SendEmailVerificationJob::class,
            fn (SendEmailVerificationJob $job): bool => $job->userId === (string) $user->id,
        );
    }

    public function test_it_rejects_duplicate_email_case_insensitively(): void
    {
        Queue::fake();
        UserModel::factory()->create(['email' => 'visitor@example.com']);

        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                register(name: "Visitor", email: "VISITOR@example.com", password: "secret-password") {
                    id
                }
            }
        ');

        $response->assertJsonPath('errors.0.extensions.code', 'EMAIL_TAKEN');
        $this->assertDatabaseCount('users', 1);
        Queue::assertNothingPushed();
    }

    public function test_it_validates_registration_input(): void
    {
        $response = $this->graphQL(/** @lang GraphQL */ '
            mutation {
                register(name: "", email: "not-an-email", password: "short") {
                    id
                }
            }
        ');

        $response->assertJsonStructure(['errors']);
        $this->assertDatabaseCount('users', 0);
    }
}
