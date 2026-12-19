<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Resolvers\Mutations;

use App\Application\Auth\DTO\AuthOutputDTO;
use App\Application\Auth\DTO\ConfirmEmailInputDTO;
use App\Application\Auth\DTO\LoginInputDTO;
use App\Application\Auth\DTO\RegisterUserInputDTO;
use App\Application\Auth\DTO\RequestPasswordResetInputDTO;
use App\Application\Auth\DTO\ResetPasswordInputDTO;
use App\Application\Auth\Port\SessionAuthenticatorInterface;
use App\Application\Auth\UseCase\ConfirmEmailUseCase;
use App\Application\Auth\UseCase\LoginUseCase;
use App\Application\Auth\UseCase\RegisterUserUseCase;
use App\Application\Auth\UseCase\RequestPasswordResetUseCase;
use App\Application\Auth\UseCase\ResetPasswordUseCase;
use App\Application\User\DTO\UserOutputDTO;
use App\Domain\User\Exception\EmailAlreadyExistsException;
use App\Domain\User\Exception\EmailNotVerifiedException;
use App\Domain\User\Exception\InvalidCredentialsException;
use App\Domain\User\Exception\InvalidPasswordResetTokenException;
use App\Domain\User\Exception\InvalidVerificationTokenException;
use App\Domain\User\Model\UserId;
use App\Infrastructure\GraphQL\Errors\EmailNotVerifiedError;
use App\Infrastructure\GraphQL\Errors\EmailTakenError;
use App\Infrastructure\GraphQL\Errors\InvalidCredentialsError;
use App\Infrastructure\GraphQL\Errors\InvalidPasswordResetTokenError;
use App\Infrastructure\GraphQL\Errors\InvalidVerificationTokenError;
use Nuwave\Lighthouse\Execution\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

final readonly class AuthMutationResolver
{
    public function __construct(
        private LoginUseCase $loginUseCase,
        private RegisterUserUseCase $registerUserUseCase,
        private ConfirmEmailUseCase $confirmEmailUseCase,
        private RequestPasswordResetUseCase $requestPasswordResetUseCase,
        private ResetPasswordUseCase $resetPasswordUseCase,
        private SessionAuthenticatorInterface $sessionAuthenticator,
    ) {}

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
            $output = ($this->loginUseCase)($input);
        } catch (InvalidCredentialsException) {
            throw new InvalidCredentialsError;
        } catch (EmailNotVerifiedException) {
            throw new EmailNotVerifiedError;
        }

        $request = $context->request();
        if ($request !== null && $request->hasSession()) {
            $this->sessionAuthenticator->login(UserId::fromString($output->user->id));
            $request->session()->regenerate();
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function register(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): UserOutputDTO
    {
        $input = new RegisterUserInputDTO(
            name: (string) $args['name'],
            email: (string) $args['email'],
            password: (string) $args['password'],
        );

        try {
            return ($this->registerUserUseCase)($input);
        } catch (EmailAlreadyExistsException) {
            throw new EmailTakenError;
        }
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function confirmEmail(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): UserOutputDTO
    {
        try {
            return ($this->confirmEmailUseCase)(new ConfirmEmailInputDTO((string) $args['token']));
        } catch (InvalidVerificationTokenException) {
            throw new InvalidVerificationTokenError;
        }
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function requestPasswordReset(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): bool
    {
        ($this->requestPasswordResetUseCase)(new RequestPasswordResetInputDTO((string) $args['email']));

        return true;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function resetPassword(mixed $root, array $args, GraphQLContext $context, ResolveInfo $info): bool
    {
        try {
            ($this->resetPasswordUseCase)(new ResetPasswordInputDTO(
                email: (string) $args['email'],
                token: (string) $args['token'],
                password: (string) $args['password'],
            ));

            return true;
        } catch (InvalidPasswordResetTokenException) {
            throw new InvalidPasswordResetTokenError;
        }
    }
}
