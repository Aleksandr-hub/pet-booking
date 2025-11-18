<?php

declare(strict_types=1);

namespace App\Infrastructure\Message;

use App\Application\Booking\Port\BookingEventPublisherInterface;
use App\Domain\Booking\Entity\Booking;
use Psr\Log\LoggerInterface;

final class LoggingBookingEventPublisher implements BookingEventPublisherInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function publishBookingCreated(Booking $booking): void
    {
        $this->logger->info('Booking created event published.', [
            'bookingId' => $booking->id()->value(),
            'hotelId' => $booking->hotelId()->value(),
            'guestId' => $booking->guestId()->value(),
            'status' => $booking->status()->value,
            'checkIn' => $booking->stayPeriod()->start()->format(\DateTimeInterface::ATOM),
            'checkOut' => $booking->stayPeriod()->end()->format(\DateTimeInterface::ATOM),
            'totalAmount' => $booking->price()->total()->amount(),
            'currency' => $booking->price()->total()->currency(),
        ]);
    }
}

