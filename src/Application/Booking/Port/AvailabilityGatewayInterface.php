<?php

declare(strict_types=1);

namespace App\Application\Booking\Port;

use App\Domain\Booking\Entity\BookingPeriod;
use App\Domain\Shared\ValueObject\HotelId;

interface AvailabilityGatewayInterface
{
    /**
     * @param BookingPeriod[] $periods
     */
    public function reserve(HotelId $hotelId, array $periods): void;
}

