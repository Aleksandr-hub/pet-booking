<?php

declare(strict_types=1);

namespace App\Domain\Booking\Event;

use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Shared\ValueObject\HotelId;
use App\Domain\Shared\ValueObject\GuestId;
use DateTimeImmutable;

/**
 * Domain event: Booking was created.
 *
 * This event is dispatched when a new booking is created in the system.
 * It contains all necessary information for event handlers/listeners.
 */
final readonly class BookingCreatedEvent
{
    public function __construct(
        public BookingId $bookingId,
        public HotelId $hotelId,
        public GuestId $guestId,
        public DateTimeImmutable $createdAt
    ) {}
}

