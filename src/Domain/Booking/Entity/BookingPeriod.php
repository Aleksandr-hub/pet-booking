<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entity;

use App\Domain\Shared\ValueObject\DateRange;
use App\Domain\Shared\ValueObject\RoomId;

final class BookingPeriod
{
    private DateRange $stay;
    private RoomId $roomId;

    private function __construct(DateRange $stay, RoomId $roomId)
    {
        $this->stay = $stay;
        $this->roomId = $roomId;
    }

    public static function create(DateRange $stay, RoomId $roomId): self
    {
        return new self($stay, $roomId);
    }

    public function stay(): DateRange
    {
        return $this->stay;
    }

    public function roomId(): RoomId
    {
        return $this->roomId;
    }
}

