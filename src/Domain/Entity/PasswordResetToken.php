<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\PasswordResetTokenId;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;

final class PasswordResetToken
{
    private PasswordResetTokenId $id;
    private UserId $userId;
    private string $tokenHash;
    private DateTimeImmutable $expiresAt;
    private DateTimeImmutable $createdAt;
    private ?DateTimeImmutable $usedAt;

    private function __construct(
        PasswordResetTokenId $id,
        UserId $userId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $usedAt
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->createdAt = $createdAt;
        $this->usedAt = $usedAt;
    }

    public static function create(UserId $userId, string $tokenHash, DateTimeImmutable $expiresAt): self
    {
        return new self(
            PasswordResetTokenId::generate(),
            $userId,
            $tokenHash,
            $expiresAt,
            new DateTimeImmutable(),
            null
        );
    }

    public static function restore(
        PasswordResetTokenId $id,
        UserId $userId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $usedAt
    ): self {
        return new self($id, $userId, $tokenHash, $expiresAt, $createdAt, $usedAt);
    }

    public function getId(): PasswordResetTokenId
    {
        return $this->id;
    }

    public function getUserId(): UserId
    {
        return $this->userId;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUsedAt(): ?DateTimeImmutable
    {
        return $this->usedAt;
    }

    public function markAsUsed(DateTimeImmutable $usedAt): void
    {
        $this->usedAt = $usedAt;
    }

    public function isExpired(DateTimeImmutable $reference): bool
    {
        return $this->expiresAt <= $reference;
    }

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }
}

