<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Entity;

use App\Domain\Entity\RefreshToken as DomainRefreshToken;
use App\Domain\ValueObject\RefreshTokenId;
use App\Domain\ValueObject\UserId;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'refresh_tokens')]
class RefreshToken
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $userId;

    #[ORM\Column(type: 'string', length: 128, unique: true)]
    private string $tokenHash;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $expiresAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $userId,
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

    public static function fromDomain(DomainRefreshToken $refreshToken): self
    {
        return new self(
            $refreshToken->getId()->value(),
            $refreshToken->getUserId()->value(),
            $refreshToken->getTokenHash(),
            $refreshToken->getExpiresAt(),
            $refreshToken->getCreatedAt()
        );
    }

    public function toDomain(): DomainRefreshToken
    {
        return DomainRefreshToken::restore(
            RefreshTokenId::fromString($this->id),
            UserId::fromString($this->userId),
            $this->tokenHash,
            $this->expiresAt,
            $this->createdAt
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): void
    {
        $this->tokenHash = $tokenHash;
    }
}

