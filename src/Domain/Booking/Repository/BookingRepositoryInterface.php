<?php

declare(strict_types=1);

namespace App\Domain\Booking\Repository;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\ValueObject\BookingId;

interface BookingRepositoryInterface
{
    public function nextIdentity(): BookingId;

    public function save(Booking $booking): void;

    public function findById(BookingId $id): ?Booking;
}

