<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Repository\BookingRepositoryInterface;
use App\Domain\Booking\ValueObject\BookingId;

final class InMemoryBookingRepository implements BookingRepositoryInterface
{
    /** @var array<string, Booking> */
    private array $storage = [];

    public function nextIdentity(): BookingId
    {
        return BookingId::generate();
    }

    public function save(Booking $booking): void
    {
        $this->storage[$booking->id()->value()] = $booking;
    }

    public function findById(BookingId $id): ?Booking
    {
        return $this->storage[$id->value()] ?? null;
    }

    /**
     * @return Booking[]
     */
    public function all(): array
    {
        return array_values($this->storage);
    }

    public function clear(): void
    {
        $this->storage = [];
    }
}

