<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use App\Infrastructure\Database\Eloquent\UserModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class CreateCategoryTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    private const MUTATION = <<<'GRAPHQL'
        mutation CreateCategory($name: String!, $type: CategoryType!, $is_fixed: Boolean!, $description: String, $parent_id: ID) {
            createCategory(name: $name, type: $type, is_fixed: $is_fixed, description: $description, parent_id: $parent_id) {
                id
                name
                type
                is_fixed
                description
                parent_id
            }
        }
    GRAPHQL;

    public function test_it_rejects_unauthenticated_category_creation(): void
    {
        $response = $this->graphQL(self::MUTATION, $this->variables());

        $response->assertJsonPath('errors.0.extensions.code', 'UNAUTHENTICATED');
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_it_allows_category_creation_with_a_web_session(): void
    {
        $user = UserModel::factory()->create();

        $response = $this->actingAs($user)->graphQL(self::MUTATION, $this->variables());

        $response->assertJsonPath('data.createCategory.name', 'Market');
        $response->assertJsonPath('data.createCategory.type', 'INCOME');
        $response->assertJsonPath('data.createCategory.is_fixed', false);
        $response->assertJsonPath('data.createCategory.description', 'Compras de mercado');
        $response->assertJsonPath('data.createCategory.parent_id', null);
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Market',
            'type' => 'INCOME',
            'is_fixed' => false,
            'description' => 'Compras de mercado',
            'parent_id' => null,
        ]);
    }

    public function test_it_allows_category_creation_with_a_bearer_token(): void
    {
        $user = UserModel::factory()->create();
        $token = $user->createToken('phpunit')->plainTextToken;

        $response = $this->graphQL(self::MUTATION, $this->variables(), [], [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertJsonPath('data.createCategory.name', 'Market');
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Market',
        ]);
    }

    public function test_it_creates_a_child_category(): void
    {
        $user = UserModel::factory()->create();

        $parentResponse = $this->actingAs($user)->graphQL(self::MUTATION, $this->variables());
        $parentId = $parentResponse->json('data.createCategory.id');

        $response = $this->actingAs($user)->graphQL(self::MUTATION, [
            ...$this->variables(),
            'name' => 'Rent',
            'type' => 'EXPENSE',
            'is_fixed' => true,
            'description' => null,
            'parent_id' => $parentId,
        ]);

        $response->assertJsonPath('data.createCategory.name', 'Rent');
        $response->assertJsonPath('data.createCategory.parent_id', (string) $parentId);
        $this->assertDatabaseHas('categories', [
            'user_id' => $user->id,
            'name' => 'Rent',
            'parent_id' => $parentId,
        ]);
    }

    public function test_it_rejects_duplicate_category_for_the_same_user(): void
    {
        $user = UserModel::factory()->create();

        $this->actingAs($user)->graphQL(self::MUTATION, $this->variables());

        $response = $this->actingAs($user)->graphQL(self::MUTATION, $this->variables());

        $response->assertJsonPath('errors.0.extensions.code', 'UNIQUE_CATEGORY');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_it_allows_the_same_category_name_for_different_users(): void
    {
        $firstUser = UserModel::factory()->create();
        $secondUser = UserModel::factory()->create();

        $this->actingAs($firstUser)->graphQL(self::MUTATION, $this->variables());
        $response = $this->actingAs($secondUser)->graphQL(self::MUTATION, $this->variables());

        $response->assertJsonPath('data.createCategory.name', 'Market');
        $this->assertDatabaseCount('categories', 2);
    }

    public function test_it_rejects_an_invalid_bearer_token(): void
    {
        $response = $this->graphQL(self::MUTATION, $this->variables(), [], [
            'Authorization' => 'Bearer invalid-token',
        ]);

        $response->assertJsonPath('errors.0.extensions.code', 'UNAUTHENTICATED');
    }

    public function test_it_rejects_stateful_requests_without_a_csrf_token(): void
    {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $user = UserModel::factory()->create();

        $response = $this->withCsrfEnforced(fn () => $this->actingAs($user)->graphQL(self::MUTATION, $this->variables(), [], [
            'Origin' => 'http://localhost:5173',
        ]));

        $response->assertStatus(419);
    }

    public function test_it_accepts_stateful_requests_with_a_valid_csrf_token(): void
    {
        config(['sanctum.stateful' => ['localhost:5173']]);
        $user = UserModel::factory()->create();

        $response = $this->withCsrfEnforced(fn () => $this->actingAs($user)
            ->withSession(['_token' => 'csrf-token'])
            ->graphQL(self::MUTATION, $this->variables(), [], [
                'Origin' => 'http://localhost:5173',
                'X-CSRF-TOKEN' => 'csrf-token',
            ]));

        $response->assertJsonPath('data.createCategory.name', 'Market');
    }

    public function test_it_allows_credentialed_cors_preflight_for_graphql(): void
    {
        $response = $this->optionsJson('/graphql', [], [
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ]);

        $response->assertNoContent();
        $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
        $response->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_it_exposes_the_csrf_cookie_endpoint(): void
    {
        $response = $this->getJson('/sanctum/csrf-cookie');

        $response->assertNoContent();
        $this->assertNotNull($response->getCookie('XSRF-TOKEN'));
    }

    /**
     * Laravel's CSRF middleware skips verification while the app environment is
     * "testing"; temporarily switch to a non-testing environment.
     *
     * @param  callable(): mixed  $callback
     */
    private function withCsrfEnforced(callable $callback): mixed
    {
        $environment = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            return $callback();
        } finally {
            $this->app['env'] = $environment;
        }
    }

    /** @return array<string, mixed> */
    private function variables(): array
    {
        return [
            'name' => 'Market',
            'type' => 'INCOME',
            'is_fixed' => false,
            'description' => 'Compras de mercado',
            'parent_id' => null,
        ];
    }
}
