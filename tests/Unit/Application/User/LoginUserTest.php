<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\Security\TokenManagerInterface;
use App\Application\Security\TokenPair;
use App\Application\User\Command\LoginUserCommand;
use App\Application\User\Exception\InvalidCredentialsException;
use App\Application\User\LoginUser;
use App\Domain\Entity\User;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class LoginUserTest extends TestCase
{
    private UserRepositoryInterface&MockObject $repository;
    private PasswordHasherInterface&MockObject $passwordHasher;
    private TokenManagerInterface&MockObject $tokenManager;
    private RefreshTokenRepositoryInterface&MockObject $refreshTokenRepository;
    private LoginUser $loginUser;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(UserRepositoryInterface::class);
        $this->passwordHasher = $this->createMock(PasswordHasherInterface::class);
        $this->tokenManager = $this->createMock(TokenManagerInterface::class);
        $this->refreshTokenRepository = $this->createMock(RefreshTokenRepositoryInterface::class);

        $this->loginUser = new LoginUser(
            $this->repository,
            $this->passwordHasher,
            $this->tokenManager,
            $this->refreshTokenRepository
        );
    }

    public function testItReturnsTokenPairForValidCredentials(): void
    {
        $command = new LoginUserCommand('user@example.com', 'valid-password');

        $hashedPassword = password_hash('valid-password', PASSWORD_ARGON2ID);
        self::assertNotFalse($hashedPassword);

        $user = User::create(
            Email::fromString('user@example.com'),
            PasswordHash::fromHash($hashedPassword),
            'John',
            'Doe'
        );

        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->with(Email::fromString('user@example.com'))
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('verify')
            ->with($user->getPasswordHash()->value(), 'valid-password')
            ->willReturn(true);

        $tokenPair = new TokenPair(
            'access.token.value',
            new DateTimeImmutable('+1 hour'),
            'refresh.token.value',
            new DateTimeImmutable('+1 month')
        );

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('deleteAllForUser')
            ->with($user->getId());

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function ($refreshToken): bool {
                return method_exists($refreshToken, 'getTokenHash')
                    && $refreshToken->getTokenHash() === hash('sha256', 'refresh.token.value');
            }));

        $this->tokenManager
            ->expects(self::once())
            ->method('createForUser')
            ->with($user)
            ->willReturn($tokenPair);

        $result = ($this->loginUser)($command);

        self::assertSame($tokenPair, $result);
    }

    public function testItThrowsWhenUserNotFound(): void
    {
        $command = new LoginUserCommand('missing@example.com', 'password');

        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->with(Email::fromString('missing@example.com'))
            ->willReturn(null);

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('deleteAllForUser');

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('save');

        $this->expectException(InvalidCredentialsException::class);

        ($this->loginUser)($command);
    }

    public function testItThrowsWhenPasswordIsInvalid(): void
    {
        $command = new LoginUserCommand('user@example.com', 'invalid-password');

        $hashedPassword = password_hash('correct-password', PASSWORD_ARGON2ID);
        self::assertNotFalse($hashedPassword);

        $user = User::create(
            Email::fromString('user@example.com'),
            PasswordHash::fromHash($hashedPassword),
            'John',
            'Doe'
        );

        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->with(Email::fromString('user@example.com'))
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('verify')
            ->with($user->getPasswordHash()->value(), 'invalid-password')
            ->willReturn(false);

        $this->tokenManager
            ->expects(self::never())
            ->method('createForUser');

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('deleteAllForUser');

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('save');

        $this->expectException(InvalidCredentialsException::class);

        ($this->loginUser)($command);
    }
}

