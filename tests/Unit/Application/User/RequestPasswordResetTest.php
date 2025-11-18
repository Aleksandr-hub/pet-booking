<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\User;

use App\Application\User\Command\RequestPasswordResetCommand;
use App\Application\User\PasswordResetNotifierInterface;
use App\Application\User\PasswordResetTokenGeneratorInterface;
use App\Application\User\RequestPasswordReset;
use App\Domain\Entity\PasswordResetToken;
use App\Domain\Entity\User;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\PasswordHash;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class RequestPasswordResetTest extends TestCase
{
    private UserRepositoryInterface&MockObject $userRepository;
    private PasswordResetTokenRepositoryInterface&MockObject $tokenRepository;
    private PasswordResetTokenGeneratorInterface&MockObject $tokenGenerator;
    private PasswordResetNotifierInterface&MockObject $notifier;
    private RequestPasswordReset $requestPasswordReset;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->tokenRepository = $this->createMock(PasswordResetTokenRepositoryInterface::class);
        $this->tokenGenerator = $this->createMock(PasswordResetTokenGeneratorInterface::class);
        $this->notifier = $this->createMock(PasswordResetNotifierInterface::class);

        $this->requestPasswordReset = new RequestPasswordReset(
            $this->userRepository,
            $this->tokenRepository,
            $this->tokenGenerator,
            $this->notifier
        );
    }

    public function testItGeneratesTokenWhenUserExists(): void
    {
        $command = new RequestPasswordResetCommand('john@example.com');

        $user = User::create(
            Email::fromString('john@example.com'),
            PasswordHash::fromHash(password_hash('StrongPass123', PASSWORD_BCRYPT) ?: ''),
            'John',
            'Doe'
        );

        $this->userRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->with(Email::fromString('john@example.com'))
            ->willReturn($user);

        $this->tokenRepository
            ->expects(self::once())
            ->method('deleteAllForUser')
            ->with($user->getId());

        $this->tokenGenerator
            ->expects(self::once())
            ->method('generate')
            ->willReturn('plain-token');

        $this->tokenRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (PasswordResetToken $token): bool {
                return $token->getTokenHash() === hash('sha256', 'plain-token');
            }));

        $this->notifier
            ->expects(self::once())
            ->method('send')
            ->with($user, self::callback(static function (PasswordResetToken $token): bool {
                return $token->getTokenHash() === hash('sha256', 'plain-token');
            }), 'plain-token');

        ($this->requestPasswordReset)($command);
    }

    public function testItDoesNothingWhenUserNotFound(): void
    {
        $command = new RequestPasswordResetCommand('missing@example.com');

        $this->userRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $this->tokenRepository
            ->expects(self::never())
            ->method('save');

        $this->notifier
            ->expects(self::never())
            ->method('send');

        ($this->requestPasswordReset)($command);
    }
}

