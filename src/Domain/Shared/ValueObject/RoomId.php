<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObject;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

final readonly class RoomId
{
    private string $value;

    private function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException('Room id cannot be empty.');
        }

        if (!Uuid::isValid($value)) {
            throw new InvalidArgumentException('Invalid room id.');
        }

        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

