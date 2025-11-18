<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\User\Command\RequestPasswordResetCommand;
use App\Domain\Entity\PasswordResetToken;
use App\Domain\Repository\PasswordResetTokenRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Domain\ValueObject\Email;
use DateInterval;
use DateTimeImmutable;
use Throwable;

final readonly class RequestPasswordReset
{
    private const TTL_MINUTES = 15;

    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordResetTokenRepositoryInterface $passwordResetTokenRepository,
        private PasswordResetTokenGeneratorInterface $tokenGenerator,
        private PasswordResetNotifierInterface $notifier
    ) {
    }

    public function __invoke(RequestPasswordResetCommand $command): void
    {
        try {
            $email = Email::fromString($command->email);
        } catch (Throwable $exception) {
            return;
        }

        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            return;
        }

        $this->passwordResetTokenRepository->deleteAllForUser($user->getId());

        $plainToken = $this->tokenGenerator->generate();
        $hashedToken = $this->hashToken($plainToken);

        $expiresAt = (new DateTimeImmutable())->add(new DateInterval(sprintf('PT%dM', self::TTL_MINUTES)));

        $passwordResetToken = PasswordResetToken::create(
            $user->getId(),
            $hashedToken,
            $expiresAt
        );

        $this->passwordResetTokenRepository->save($passwordResetToken);

        $this->notifier->send($user, $passwordResetToken, $plainToken);
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}

