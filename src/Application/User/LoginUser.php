<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\Security\TokenManagerInterface;
use App\Application\Security\TokenPair;
use App\Application\User\Command\LoginUserCommand;
use App\Application\User\Exception\InvalidCredentialsException;
use App\Domain\Entity\RefreshToken as DomainRefreshToken;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;

final readonly class LoginUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private TokenManagerInterface $tokenManager,
        private RefreshTokenRepositoryInterface $refreshTokenRepository
    ) {
    }

    public function __invoke(LoginUserCommand $command): TokenPair
    {
        $email = Email::fromString($command->email);

        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            throw InvalidCredentialsException::create();
        }

        $isPasswordValid = $this->passwordHasher->verify(
            $user->getPasswordHash()->value(),
            $command->password
        );

        if (!$isPasswordValid) {
            throw InvalidCredentialsException::create();
        }

        $tokenPair = $this->tokenManager->createForUser($user);

        $this->refreshTokenRepository->deleteAllForUser($user->getId());
        $this->refreshTokenRepository->save(
            DomainRefreshToken::create(
                $user->getId(),
                $this->hashToken($tokenPair->refreshToken),
                $tokenPair->refreshTokenExpiresAt
            )
        );

        return $tokenPair;
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

