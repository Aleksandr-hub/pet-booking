<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\TokenManagerInterface;
use App\Application\Security\TokenPair;
use App\Application\User\Command\RefreshAccessTokenCommand;
use App\Application\User\Exception\InvalidRefreshTokenException;
use App\Application\User\RefreshAccessToken;
use App\Domain\Entity\RefreshToken;
use App\Domain\Entity\User;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\RefreshTokenId;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class RefreshAccessTokenTest extends TestCase
{
    private TokenManagerInterface&MockObject $tokenManager;
    private RefreshTokenRepositoryInterface&MockObject $refreshTokenRepository;
    private UserRepositoryInterface&MockObject $userRepository;
    private RefreshAccessToken $refreshAccessToken;

    protected function setUp(): void
    {
        $this->tokenManager = $this->createMock(TokenManagerInterface::class);
        $this->refreshTokenRepository = $this->createMock(RefreshTokenRepositoryInterface::class);
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);

        $this->refreshAccessToken = new RefreshAccessToken(
            $this->tokenManager,
            $this->refreshTokenRepository,
            $this->userRepository
        );
    }

    public function testItReturnsNewTokenPairForValidRefreshToken(): void
    {
        $command = new RefreshAccessTokenCommand('refresh-token');

        $userId = UserId::generate();
        $payload = [
            'sub' => $userId->value(),
            'type' => 'refresh',
        ];

        $storedToken = RefreshToken::restore(
            RefreshTokenId::generate(),
            $userId,
            hash('sha256', 'refresh-token'),
            new DateTimeImmutable('+5 minutes'),
            new DateTimeImmutable('-5 minutes')
        );

        $hashedPassword = password_hash('StrongPass123', PASSWORD_BCRYPT);
        self::assertNotFalse($hashedPassword);

        $user = User::create(
            Email::fromString('user@example.com'),
            PasswordHash::fromHash($hashedPassword),
            'First',
            'User'
        );

        $newTokenPair = new TokenPair(
            'new-access',
            new DateTimeImmutable('+1 hour'),
            'new-refresh',
            new DateTimeImmutable('+1 month')
        );

        $this->tokenManager
            ->expects(self::once())
            ->method('decode')
            ->with('refresh-token')
            ->willReturn($payload);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('findByTokenHash')
            ->with(hash('sha256', 'refresh-token'))
            ->willReturn($storedToken);

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->with($userId)
            ->willReturn($user);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('deleteAllForUser')
            ->with($userId);

        $this->tokenManager
            ->expects(self::once())
            ->method('createForUser')
            ->with($user)
            ->willReturn($newTokenPair);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function ($refreshToken): bool {
                return method_exists($refreshToken, 'getTokenHash')
                    && $refreshToken->getTokenHash() === hash('sha256', 'new-refresh');
            }));

        $result = ($this->refreshAccessToken)($command);

        self::assertSame($newTokenPair, $result);
    }

    public function testItThrowsWhenTokenCannotBeDecoded(): void
    {
        $command = new RefreshAccessTokenCommand('broken-token');

        $this->tokenManager
            ->expects(self::once())
            ->method('decode')
            ->willThrowException(new \RuntimeException('Invalid token'));

        $this->expectException(InvalidRefreshTokenException::class);

        ($this->refreshAccessToken)($command);
    }

    public function testItThrowsWhenTokenNotFound(): void
    {
        $command = new RefreshAccessTokenCommand('missing-token');
        $userId = UserId::generate();

        $this->tokenManager
            ->expects(self::once())
            ->method('decode')
            ->willReturn([
                'sub' => $userId->value(),
                'type' => 'refresh',
            ]);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('findByTokenHash')
            ->with(hash('sha256', 'missing-token'))
            ->willReturn(null);

        $this->expectException(InvalidRefreshTokenException::class);

        ($this->refreshAccessToken)($command);
    }

    public function testItThrowsWhenTokenExpired(): void
    {
        $command = new RefreshAccessTokenCommand('expired-token');
        $userId = UserId::generate();

        $storedToken = RefreshToken::restore(
            RefreshTokenId::generate(),
            $userId,
            hash('sha256', 'expired-token'),
            new DateTimeImmutable('-1 minute'),
            new DateTimeImmutable('-10 minutes')
        );

        $this->tokenManager
            ->expects(self::once())
            ->method('decode')
            ->willReturn([
                'sub' => $userId->value(),
                'type' => 'refresh',
            ]);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('findByTokenHash')
            ->with(hash('sha256', 'expired-token'))
            ->willReturn($storedToken);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('delete')
            ->with($storedToken);

        $this->expectException(InvalidRefreshTokenException::class);

        ($this->refreshAccessToken)($command);
    }
}

