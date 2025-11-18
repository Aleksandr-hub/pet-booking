<?php

declare(strict_types=1);

namespace App\Domain\ValueObject;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

final readonly class PasswordResetTokenId
{
    private function __construct(
        private UuidInterface $value
    ) {
    }

    public static function generate(): self
    {
        return new self(Uuid::uuid7());
    }

    public static function fromString(string $id): self
    {
        if (!Uuid::isValid($id)) {
            throw new InvalidArgumentException(sprintf('Invalid UUID format for PasswordResetTokenId: %s', $id));
        }

        return new self(Uuid::fromString($id));
    }

    public function value(): string
    {
        return $this->value->toString();
    }

    public function equals(self $other): bool
    {
        return $this->value->equals($other->value);
    }

    public function __toString(): string
    {
        return $this->value();
    }
}

