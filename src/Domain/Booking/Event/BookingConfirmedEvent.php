<?php

declare(strict_types=1);

namespace App\Domain\Booking\Event;

use App\Domain\Booking\ValueObject\BookingId;

/**
 * Domain event: Booking was confirmed.
 *
 * This event is dispatched when a booking status changes to "Confirmed".
 */
final readonly class BookingConfirmedEvent
{
    public function __construct(
        public BookingId $bookingId
    ) {}
}

