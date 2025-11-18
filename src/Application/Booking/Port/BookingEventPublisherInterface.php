<?php

declare(strict_types=1);

namespace App\Application\Booking\Port;

use App\Domain\Booking\Entity\Booking;

interface BookingEventPublisherInterface
{
    public function publishBookingCreated(Booking $booking): void;
}

