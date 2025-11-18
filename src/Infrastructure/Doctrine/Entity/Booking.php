<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Entity;

use App\Domain\Booking\Entity\Booking as DomainBooking;
use App\Domain\Booking\Entity\BookingPeriod;
use App\Domain\Booking\ValueObject\BookingExtra;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingPriceBreakdown;
use App\Domain\Booking\ValueObject\BookingSource;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResidentsGroup;
use App\Domain\Shared\ValueObject\DateRange;
use App\Domain\Shared\ValueObject\GuestId;
use App\Domain\Shared\ValueObject\HotelId;
use App\Domain\Shared\ValueObject\Money;
use App\Domain\Shared\ValueObject\RoomId;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'bookings')]
class Booking
{
    #[ORM\Id]
    #[ORM\Column(type: Types::GUID)]
    private string $id;

    #[ORM\Column(length: 36)]
    private string $hotelId;

    #[ORM\Column(length: 36)]
    private string $guestId;

    #[ORM\Column(length: 36)]
    private string $roomId;

    #[ORM\Column(type: Types::STRING, length: 32)]
    private string $status;

    #[ORM\Column(type: Types::STRING, length: 32)]
    private string $source;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $checkIn;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $checkOut;

    #[ORM\Column(type: Types::INTEGER)]
    private int $adults;

    #[ORM\Column(type: Types::JSON)]
    private array $childrenAges = [];

    #[ORM\Column(type: Types::INTEGER)]
    private int $basePriceAmount;

    #[ORM\Column(type: Types::INTEGER)]
    private int $extrasTotalAmount;

    #[ORM\Column(type: Types::INTEGER)]
    private int $totalAmount;

    #[ORM\Column(type: Types::STRING, length: 3)]
    private string $currency;

    #[ORM\Column(type: Types::JSON)]
    private array $periods = [];

    #[ORM\Column(type: Types::JSON)]
    private array $extras = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $updatedAt;

    public static function fromDomain(DomainBooking $booking): self
    {
        $entity = new self();
        $entity->id = $booking->id()->value();
        $entity->applyDomain($booking);

        return $entity;
    }

    public function applyDomain(DomainBooking $booking): void
    {
        $this->hotelId = $booking->hotelId()->value();
        $this->guestId = $booking->guestId()->value();
        $this->roomId = $booking->periods()[0]->roomId()->value();
        $this->status = $booking->status()->value;
        $this->source = $booking->source()->value;
        $this->checkIn = $booking->stayPeriod()->start();
        $this->checkOut = $booking->stayPeriod()->end();
        $this->adults = $booking->residentsGroup()->adults();
        $this->childrenAges = $booking->residentsGroup()->childrenAges();

        $this->basePriceAmount = $booking->price()->basePrice()->amount();
        $this->extrasTotalAmount = $booking->price()->extrasTotal()->amount();
        $this->totalAmount = $booking->price()->total()->amount();
        $this->currency = $booking->price()->total()->currency();

        $this->periods = array_map(
            static fn(BookingPeriod $period): array => [
                'roomId' => $period->roomId()->value(),
                'start' => $period->stay()->start()->format(DateTimeInterface::ATOM),
                'end' => $period->stay()->end()->format(DateTimeInterface::ATOM),
            ],
            $booking->periods()
        );

        $this->extras = array_map(
            static fn(BookingExtra $extra): array => [
                'name' => $extra->name(),
                'amount' => $extra->price()->amount(),
            ],
            $booking->extras()
        );

        $this->createdAt = $booking->createdAt();
        $this->updatedAt = $booking->updatedAt();
    }

    public function toDomain(): DomainBooking
    {
        $stay = DateRange::between($this->checkIn, $this->checkOut);
        $residents = ResidentsGroup::fromAdultsAndChildren($this->adults, $this->childrenAges);
        $periods = array_map(
            static fn(array $row): BookingPeriod => BookingPeriod::create(
                DateRange::between(
                    new DateTimeImmutable($row['start']),
                    new DateTimeImmutable($row['end'])
                ),
                RoomId::fromString($row['roomId'])
            ),
            $this->periods
        );

        $extras = array_map(
            fn(array $row): BookingExtra => BookingExtra::create(
                $row['name'],
                Money::fromMinor($row['amount'], $this->currency)
            ),
            $this->extras
        );

        $price = BookingPriceBreakdown::compose(
            Money::fromMinor($this->basePriceAmount, $this->currency),
            Money::fromMinor($this->extrasTotalAmount, $this->currency)
        );

        return DomainBooking::restore(
            BookingId::fromString($this->id),
            HotelId::fromString($this->hotelId),
            GuestId::fromString($this->guestId),
            $stay,
            $residents,
            BookingStatus::from($this->status),
            BookingSource::from($this->source),
            $price,
            $periods,
            $extras,
            $this->createdAt,
            $this->updatedAt
        );
    }
}

