<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use App\Domain\Shared\ValueObject\Money;
use InvalidArgumentException;

final readonly class BookingExtra
{
    private string $name;
    private Money $price;

    private function __construct(string $name, Money $price)
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Extra name cannot be empty.');
        }

        $this->name = $name;
        $this->price = $price;
    }

    public static function create(string $name, Money $price): self
    {
        return new self($name, $price);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function price(): Money
    {
        return $this->price;
    }
}

