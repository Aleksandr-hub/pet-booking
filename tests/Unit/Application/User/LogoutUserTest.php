<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\User\Command\LogoutUserCommand;
use App\Application\User\LogoutUser;
use App\Domain\Entity\RefreshToken;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\ValueObject\RefreshTokenId;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class LogoutUserTest extends TestCase
{
    private TokenManagerInterface&MockObject $tokenManager;
    private RefreshTokenRepositoryInterface&MockObject $refreshTokenRepository;
    private LogoutUser $logoutUser;

    protected function setUp(): void
    {
        $this->tokenManager = $this->createMock(TokenManagerInterface::class);
        $this->refreshTokenRepository = $this->createMock(RefreshTokenRepositoryInterface::class);

        $this->logoutUser = new LogoutUser(
            $this->tokenManager,
            $this->refreshTokenRepository
        );
    }

    public function testItDeletesRefreshToken(): void
    {
        $userId = UserId::generate();
        $refreshTokenString = 'refresh.token.value';
        $hashedToken = hash('sha256', $refreshTokenString);

        $command = new LogoutUserCommand($refreshTokenString, $userId->value());

        $storedToken = RefreshToken::restore(
            RefreshTokenId::generate(),
            $userId,
            $hashedToken,
            new DateTimeImmutable('+30 minutes'),
            new DateTimeImmutable('-5 minutes')
        );

        $this->tokenManager
            ->expects(self::once())
            ->method('decode')
            ->with($refreshTokenString)
            ->willReturn([
                'type' => 'refresh',
            ]);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('findByTokenHash')
            ->with($hashedToken)
            ->willReturn($storedToken);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('delete')
            ->with($storedToken);

        ($this->logoutUser)($command);
    }

    public function testItDoesNothingWhenTokenInvalid(): void
    {
        $command = new LogoutUserCommand('invalid-token', 'not-a-uuid');

        $this->tokenManager
            ->expects(self::never())
            ->method('decode');

        $this->refreshTokenRepository
            ->expects(self::never())
            ->method('findByTokenHash');

        ($this->logoutUser)($command);
    }
}

