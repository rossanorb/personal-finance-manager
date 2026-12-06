<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class UserQueryTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_it_finds_a_user_by_id(): void
    {
        $user = UserModel::factory()->create([
            'name' => 'Alice Smith',
            'email' => 'alice@example.com',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            query FindUser($id: ID!) {
                user(id: $id) {
                    id
                    name
                    email
                    email_verified_at
                    created_at
                    updated_at
                }
            }
        ', [
            'id' => (string) $user->id,
        ]);

        $response->assertJsonPath('data.user.id', (string) $user->id);
        $response->assertJsonPath('data.user.name', 'Alice Smith');
        $response->assertJsonPath('data.user.email', 'alice@example.com');
        $response->assertJsonPath('data.user.email_verified_at', $user->email_verified_at?->toDateTimeString());
    }

    public function test_it_finds_a_user_by_email(): void
    {
        $user = UserModel::factory()->create([
            'email' => 'alice@example.com',
        ]);

        $response = $this->graphQL(/** @lang GraphQL */ '
            query FindUser($email: String!) {
                user(email: $email) {
                    id
                    email
                }
            }
        ', [
            'email' => 'alice@example.com',
        ]);

        $response->assertJsonPath('data.user.id', (string) $user->id);
        $response->assertJsonPath('data.user.email', 'alice@example.com');
    }

    public function test_it_returns_null_when_a_user_is_not_found(): void
    {
        $response = $this->graphQL(/** @lang GraphQL */ '
            query {
                user(id: 999999) {
                    id
                }
            }
        ');

        $response->assertJsonPath('data.user', null);
    }

    public function test_it_lists_users_with_pagination_and_name_filter(): void
    {
        $alice = UserModel::factory()->create(['name' => 'Alice Smith']);
        UserModel::factory()->create(['name' => 'Bob Jones']);

        $response = $this->graphQL(/** @lang GraphQL */ '
            query {
                users(name: "Alice%", first: 10) {
                    data {
                        id
                        name
                        email
                    }
                    paginatorInfo {
                        total
                        perPage
                        currentPage
                        lastPage
                    }
                }
            }
        ');

        $response->assertJsonCount(1, 'data.users.data');
        $response->assertJsonPath('data.users.data.0.id', (string) $alice->id);
        $response->assertJsonPath('data.users.data.0.name', 'Alice Smith');
        $response->assertJsonPath('data.users.paginatorInfo.total', 1);
        $response->assertJsonPath('data.users.paginatorInfo.currentPage', 1);
    }

    public function test_it_paginates_users(): void
    {
        $users = UserModel::factory()->count(3)->create();

        $response = $this->graphQL(/** @lang GraphQL */ '
            query {
                users(first: 2, page: 2) {
                    data {
                        id
                    }
                    paginatorInfo {
                        total
                        perPage
                        currentPage
                        lastPage
                    }
                }
            }
        ');

        $response->assertJsonCount(1, 'data.users.data');
        $response->assertJsonPath('data.users.data.0.id', (string) $users[2]->id);
        $response->assertJsonPath('data.users.paginatorInfo.total', 3);
        $response->assertJsonPath('data.users.paginatorInfo.perPage', 2);
        $response->assertJsonPath('data.users.paginatorInfo.currentPage', 2);
        $response->assertJsonPath('data.users.paginatorInfo.lastPage', 2);
    }
}
