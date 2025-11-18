<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\Security\PasswordHasherInterface;
use App\Application\User\Command\ResetPasswordCommand;
use App\Application\User\Exception\PasswordResetTokenExpiredException;
use App\Application\User\Exception\PasswordResetTokenUsedException;
use App\Application\User\ResetPassword;
use App\Domain\Entity\PasswordResetToken;
use App\Domain\Entity\User;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\Repository\RefreshTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ResetPasswordTest extends TestCase
{
    private PasswordResetTokenRepositoryInterface&MockObject $tokenRepository;
    private UserRepositoryInterface&MockObject $userRepository;
    private PasswordHasherInterface&MockObject $passwordHasher;
    private RefreshTokenRepositoryInterface&MockObject $refreshTokenRepository;
    private ResetPassword $resetPassword;

    protected function setUp(): void
    {
        $this->tokenRepository = $this->createMock(PasswordResetTokenRepositoryInterface::class);
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->passwordHasher = $this->createMock(PasswordHasherInterface::class);
        $this->refreshTokenRepository = $this->createMock(RefreshTokenRepositoryInterface::class);

        $this->resetPassword = new ResetPassword(
            $this->tokenRepository,
            $this->userRepository,
            $this->passwordHasher,
            $this->refreshTokenRepository
        );
    }

    public function testItResetsPassword(): void
    {
        $command = new ResetPasswordCommand('reset-token', 'NewStrong123');

        $user = User::create(
            Email::fromString('john@example.com'),
            PasswordHash::fromHash(password_hash('OldPassword', PASSWORD_BCRYPT) ?: ''),
            'John',
            'Doe'
        );

        $passwordResetToken = PasswordResetToken::create(
            $user->getId(),
            hash('sha256', 'reset-token'),
            new DateTimeImmutable('+10 minutes')
        );

        $this->tokenRepository
            ->expects(self::once())
            ->method('findByHash')
            ->with(hash('sha256', 'reset-token'))
            ->willReturn($passwordResetToken);

        $this->userRepository
            ->expects(self::once())
            ->method('findById')
            ->with($user->getId())
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('hash')
            ->with('NewStrong123')
            ->willReturn(password_hash('NewStrong123', PASSWORD_BCRYPT) ?: '');

        $this->userRepository
            ->expects(self::once())
            ->method('save')
            ->with($user);

        $this->refreshTokenRepository
            ->expects(self::once())
            ->method('deleteAllForUser')
            ->with($user->getId());

        $this->tokenRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (PasswordResetToken $token): bool {
                return $token->isUsed();
            }));

        ($this->resetPassword)($command);
    }

    public function testItThrowsWhenTokenExpired(): void
    {
        $command = new ResetPasswordCommand('expired-token', 'NewStrong123');

        $token = PasswordResetToken::create(
            UserId::generate(),
            hash('sha256', 'expired-token'),
            new DateTimeImmutable('-1 minute')
        );

        $this->tokenRepository
            ->expects(self::once())
            ->method('findByHash')
            ->willReturn($token);

        $this->tokenRepository
            ->expects(self::once())
            ->method('delete')
            ->with($token);

        $this->expectException(PasswordResetTokenExpiredException::class);

        ($this->resetPassword)($command);
    }

    public function testItThrowsWhenTokenUsed(): void
    {
        $command = new ResetPasswordCommand('used-token', 'NewStrong123');

        $token = PasswordResetToken::create(
            UserId::generate(),
            hash('sha256', 'used-token'),
            new DateTimeImmutable('+10 minutes')
        );
        $token->markAsUsed(new DateTimeImmutable('-1 minute'));

        $this->tokenRepository
            ->expects(self::once())
            ->method('findByHash')
            ->willReturn($token);

        $this->tokenRepository
            ->expects(self::once())
            ->method('delete')
            ->with($token);

        $this->expectException(PasswordResetTokenUsedException::class);

        ($this->resetPassword)($command);
    }
}

