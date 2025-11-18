<?php

declare(strict_types=1);

namespace App\Application\Booking\Dto;

use DateTimeImmutable;

final readonly class BookingSummary
{
    public function __construct(
        public string $bookingId,
        public string $status,
        public DateTimeImmutable $checkIn,
        public DateTimeImmutable $checkOut,
        public int $totalAmount,
        public string $currency,
    ) {
    }
}

