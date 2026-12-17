<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use App\Application\Auth\DTO\AuthOutputDTO;
use App\Application\Auth\DTO\LoginInputDTO;
use App\Application\Auth\UseCase\LoginUseCase;
use App\Domain\User\Exception\InvalidCredentialsException;
use App\Infrastructure\GraphQL\Errors\InvalidCredentialsError;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class AuthMutationResolver
{
    public function __construct(private LoginUseCase $loginUseCase) {}

    /**
     * @param  array<string, mixed>  $args
     */
    public function login(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): AuthOutputDTO
    {
        $input = new LoginInputDTO(
            email: (string) $args['email'],
            password: (string) $args['password'],
            device: isset($args['device']) ? (string) $args['device'] : 'api',
        );

        try {
            return ($this->loginUseCase)($input);
        } catch (InvalidCredentialsException) {
            throw new InvalidCredentialsError;
        }
    }
}
