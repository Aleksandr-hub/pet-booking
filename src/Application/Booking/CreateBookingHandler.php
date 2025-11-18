<?php

declare(strict_types=1);

namespace App\Application\Booking;

use App\Application\Booking\Command\CreateBookingCommand;
use App\Application\Booking\Dto\BookingSummary;
use App\Application\Booking\Port\AvailabilityGatewayInterface;
use App\Application\Booking\Port\BookingEventPublisherInterface;
use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\BookingPeriod;
use App\Domain\Booking\Repository\BookingRepositoryInterface;
use App\Domain\Booking\Service\BookingPriceCalculator;
use App\Domain\Booking\ValueObject\BookingExtra;
use App\Domain\Booking\ValueObject\BookingSource;
use App\Domain\Booking\ValueObject\ResidentsGroup;
use App\Domain\Shared\ValueObject\DateRange;
use App\Domain\Shared\ValueObject\GuestId;
use App\Domain\Shared\ValueObject\HotelId;
use App\Domain\Shared\ValueObject\RoomId;
use App\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
use InvalidArgumentException;

final class CreateBookingHandler
{
    public function __construct(
        private BookingRepositoryInterface $bookingRepository,
        private AvailabilityGatewayInterface $availabilityGateway,
        private BookingEventPublisherInterface $eventPublisher,
        private BookingPriceCalculator $priceCalculator,
    ) {
    }

    public function __invoke(CreateBookingCommand $command): BookingSummary
    {
        $stay = DateRange::between($command->checkIn, $command->checkOut);
        $residents = ResidentsGroup::fromAdultsAndChildren($command->adults, $command->childrenAges);
        $source = BookingSource::fromString($command->source);

        $basePrice = Money::fromMinor($command->basePriceAmount, $command->currency);
        $extras = $this->mapExtras($command->extras, $command->currency);
        $priceBreakdown = $this->priceCalculator->calculate($basePrice, $extras);

        $bookingId = $this->bookingRepository->nextIdentity();

        $period = BookingPeriod::create($stay, RoomId::fromString($command->roomId));

        $booking = Booking::request(
            $bookingId,
            HotelId::fromString($command->hotelId),
            GuestId::fromString($command->guestId),
            $stay,
            $residents,
            $source,
            $priceBreakdown,
            [$period],
            $extras,
            new DateTimeImmutable()
        );

        $this->availabilityGateway->reserve($booking->hotelId(), $booking->periods());

        $this->bookingRepository->save($booking);
        $this->eventPublisher->publishBookingCreated($booking);

        return new BookingSummary(
            bookingId: $booking->id()->value(),
            status: $booking->status()->value,
            checkIn: $booking->stayPeriod()->start(),
            checkOut: $booking->stayPeriod()->end(),
            totalAmount: $booking->price()->total()->amount(),
            currency: $booking->price()->total()->currency(),
        );
    }

    /**
     * @param array<int, array{name: string, amount: int}> $extras
     * @return BookingExtra[]
     */
    private function mapExtras(array $extras, string $currency): array
    {
        $mapped = [];

        foreach ($extras as $extra) {
            if (!isset($extra['name'], $extra['amount'])) {
                throw new InvalidArgumentException('Each extra must contain name and amount.');
            }

            $amount = (int) $extra['amount'];
            if ($amount < 0) {
                throw new InvalidArgumentException('Extra amount cannot be negative.');
            }

            $mapped[] = BookingExtra::create($extra['name'], Money::fromMinor($amount, $currency));
        }

        return $mapped;
    }
}

