<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use InvalidArgumentException;
use Ramsey\Uuid\Uuid;

final readonly class BookingId
{
    private string $value;

    private function __construct(string $value)
    {
        if (!Uuid::isValid($value)) {
            throw new InvalidArgumentException('Invalid booking id.');
        }

        $this->value = $value;
    }

    public static function generate(): self
    {
        return new self(Uuid::uuid7()->toString());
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

