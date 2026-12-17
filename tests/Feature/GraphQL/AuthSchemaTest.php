<?php

declare(strict_types=1);

namespace Tests\Feature\GraphQL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

final class AuthSchemaTest extends TestCase
{
    use MakesGraphQLRequests;
    use RefreshDatabase;

    public function test_user_queries_are_removed_from_the_schema(): void
    {
        $this->graphQL(/** @lang GraphQL */ '
            query {
                user(id: 1) {
                    id
                }
            }
        ')->assertJsonStructure(['errors']);

        $this->graphQL(/** @lang GraphQL */ '
            query {
                users {
                    data {
                        id
                    }
                }
            }
        ')->assertJsonStructure(['errors']);
    }

    public function test_auth_mutations_and_user_type_remain_in_the_schema(): void
    {
        $queryFields = $this->graphQL(/** @lang GraphQL */ '
            query {
                __type(name: "Query") {
                    fields {
                        name
                    }
                }
            }
        ')->json('data.__type.fields');

        $queryFieldNames = array_column($queryFields, 'name');

        $this->assertNotContains('user', $queryFieldNames);
        $this->assertNotContains('users', $queryFieldNames);

        $mutationFields = $this->graphQL(/** @lang GraphQL */ '
            query {
                __type(name: "Mutation") {
                    fields {
                        name
                    }
                }
            }
        ')->json('data.__type.fields');

        $mutationFieldNames = array_column($mutationFields, 'name');

        foreach (['register', 'confirmEmail', 'requestPasswordReset', 'resetPassword', 'login'] as $field) {
            $this->assertContains($field, $mutationFieldNames);
        }

        $this->graphQL(/** @lang GraphQL */ '
            query {
                __type(name: "User") {
                    name
                    fields {
                        name
                    }
                }
            }
        ')->assertJsonPath('data.__type.name', 'User');

        $this->graphQL(/** @lang GraphQL */ '
            query {
                health
            }
        ')->assertJsonPath('data.health', 'ok');
    }
}
