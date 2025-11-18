<?php

declare(strict_types=1);

namespace App\Domain\Booking\Event;

use App\Domain\Booking\ValueObject\BookingId;

/**
 * Domain event: Booking was cancelled.
 *
 * This event is dispatched when a booking is cancelled.
 */
final readonly class BookingCancelledEvent
{
    public function __construct(
        public BookingId $bookingId
    ) {}
}

