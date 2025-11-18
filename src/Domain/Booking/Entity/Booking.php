<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entity;

use App\Domain\Booking\ValueObject\BookingExtra;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingPriceBreakdown;
use App\Domain\Booking\ValueObject\BookingSource;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResidentsGroup;
use App\Domain\Shared\ValueObject\DateRange;
use App\Domain\Shared\ValueObject\GuestId;
use App\Domain\Shared\ValueObject\HotelId;
use DateTimeImmutable;
use InvalidArgumentException;

final class Booking
{
    private BookingId $id;
    private HotelId $hotelId;
    private GuestId $guestId;
    private DateRange $stayPeriod;
    private ResidentsGroup $residentsGroup;
    private BookingStatus $status;
    private BookingSource $source;
    private BookingPriceBreakdown $price;
    /** @var BookingPeriod[] */
    private array $periods;
    /** @var BookingExtra[] */
    private array $extras;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    /**
     * @param BookingPeriod[] $periods
     * @param BookingExtra[]  $extras
     */
    private function __construct(
        BookingId $id,
        HotelId $hotelId,
        GuestId $guestId,
        DateRange $stayPeriod,
        ResidentsGroup $residentsGroup,
        BookingStatus $status,
        BookingSource $source,
        BookingPriceBreakdown $price,
        array $periods,
        array $extras,
        DateTimeImmutable $createdAt
    ) {
        if ($periods === []) {
            throw new InvalidArgumentException('Booking must contain at least one period.');
        }

        $this->id = $id;
        $this->hotelId = $hotelId;
        $this->guestId = $guestId;
        $this->stayPeriod = $stayPeriod;
        $this->residentsGroup = $residentsGroup;
        $this->status = $status;
        $this->source = $source;
        $this->price = $price;
        $this->periods = $periods;
        $this->extras = $extras;
        $this->createdAt = $createdAt;
        $this->updatedAt = $createdAt;
    }

    /**
     * @param BookingPeriod[] $periods
     * @param BookingExtra[]  $extras
     */
    public static function request(
        BookingId $id,
        HotelId $hotelId,
        GuestId $guestId,
        DateRange $stayPeriod,
        ResidentsGroup $residentsGroup,
        BookingSource $source,
        BookingPriceBreakdown $price,
        array $periods,
        array $extras,
        DateTimeImmutable $createdAt
    ): self {
        self::assertNoOverlappingPeriods($periods);

        return new self(
            $id,
            $hotelId,
            $guestId,
            $stayPeriod,
            $residentsGroup,
            BookingStatus::Requested,
            $source,
            $price,
            $periods,
            $extras,
            $createdAt
        );
    }

    /**
     * @param BookingPeriod[] $periods
     * @param BookingExtra[]  $extras
     */
    public static function restore(
        BookingId $id,
        HotelId $hotelId,
        GuestId $guestId,
        DateRange $stayPeriod,
        ResidentsGroup $residentsGroup,
        BookingStatus $status,
        BookingSource $source,
        BookingPriceBreakdown $price,
        array $periods,
        array $extras,
        DateTimeImmutable $createdAt,
        DateTimeImmutable $updatedAt
    ): self {
        self::assertNoOverlappingPeriods($periods);

        $booking = new self(
            $id,
            $hotelId,
            $guestId,
            $stayPeriod,
            $residentsGroup,
            $status,
            $source,
            $price,
            $periods,
            $extras,
            $createdAt
        );

        $booking->updatedAt = $updatedAt;

        return $booking;
    }

    /**
     * @param BookingPeriod[] $periods
     */
    private static function assertNoOverlappingPeriods(array $periods): void
    {
        foreach ($periods as $period) {
            if (!$period instanceof BookingPeriod) {
                throw new InvalidArgumentException('Booking periods must be instances of BookingPeriod.');
            }
        }

        $count = count($periods);
        for ($i = 0; $i < $count; ++$i) {
            for ($j = $i + 1; $j < $count; ++$j) {
                if ($periods[$i]->stay()->overlaps($periods[$j]->stay())) {
                    throw new InvalidArgumentException('Booking periods cannot overlap.');
                }
            }
        }
    }

    public function confirm(DateTimeImmutable $confirmedAt): void
    {
        if ($this->status === BookingStatus::Cancelled) {
            throw new InvalidArgumentException('Cancelled booking cannot be confirmed.');
        }

        $this->status = BookingStatus::Confirmed;
        $this->updatedAt = $confirmedAt;
    }

    public function cancel(DateTimeImmutable $cancelledAt): void
    {
        if ($this->status === BookingStatus::Cancelled) {
            return;
        }

        $this->status = BookingStatus::Cancelled;
        $this->updatedAt = $cancelledAt;
    }

    public function id(): BookingId
    {
        return $this->id;
    }

    public function hotelId(): HotelId
    {
        return $this->hotelId;
    }

    public function guestId(): GuestId
    {
        return $this->guestId;
    }

    public function stayPeriod(): DateRange
    {
        return $this->stayPeriod;
    }

    public function residentsGroup(): ResidentsGroup
    {
        return $this->residentsGroup;
    }

    public function status(): BookingStatus
    {
        return $this->status;
    }

    public function source(): BookingSource
    {
        return $this->source;
    }

    /**
     * @return BookingPeriod[]
     */
    public function periods(): array
    {
        return $this->periods;
    }

    /**
     * @return BookingExtra[]
     */
    public function extras(): array
    {
        return $this->extras;
    }

    public function price(): BookingPriceBreakdown
    {
        return $this->price;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}

