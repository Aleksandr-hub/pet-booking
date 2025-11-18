<?php

declare(strict_types=1);

namespace App\Application\Booking\Command;

use DateTimeImmutable;

final class CreateBookingCommand
{
    /**
     * @param array<int, array{name: string, amount: int}> $extras
     * @param array<int, int> $childrenAges
     */
    public function __construct(
        public readonly string $hotelId,
        public readonly string $guestId,
        public readonly string $roomId,
        public readonly string $source,
        public readonly DateTimeImmutable $checkIn,
        public readonly DateTimeImmutable $checkOut,
        public readonly int $adults,
        public readonly array $childrenAges,
        public readonly string $currency,
        public readonly int $basePriceAmount,
        public readonly array $extras = [],
    ) {
    }
}

