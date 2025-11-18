<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

enum BookingStatus: string
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function isFinal(): bool
    {
        return $this === self::Confirmed || $this === self::Cancelled;
    }
}

