<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\RefreshTokenId;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;

final class RefreshToken
{
    private RefreshTokenId $id;
    private UserId $userId;
    private string $tokenHash;
    private DateTimeImmutable $expiresAt;
    private DateTimeImmutable $createdAt;

    private function __construct(
        RefreshTokenId $id,
        UserId $userId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $createdAt
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->createdAt = $createdAt;
    }

    public static function create(UserId $userId, string $tokenHash, DateTimeImmutable $expiresAt): self
    {
        return new self(
            RefreshTokenId::generate(),
            $userId,
            $tokenHash,
            $expiresAt,
            new DateTimeImmutable()
        );
    }

    public static function restore(
        RefreshTokenId $id,
        UserId $userId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $createdAt
    ): self {
        return new self($id, $userId, $tokenHash, $expiresAt, $createdAt);
    }

    public function getId(): RefreshTokenId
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

    public function isExpired(DateTimeImmutable $referenceTime): bool
    {
        return $this->expiresAt <= $referenceTime;
    }
}

