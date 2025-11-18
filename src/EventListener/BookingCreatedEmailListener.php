<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use App\Domain\Booking\Event\BookingCreatedEvent;

/**
 * Example of EventListener - simple, one event, one responsibility.
 *
 * This listener sends a welcome email when a booking is created.
 * Uses EventListener because:
 * - Single event (BookingCreatedEvent)
 * - Simple logic (send email)
 * - Clear responsibility
 */
#[AsEventListener(event: BookingCreatedEvent::class, priority: 5)]
final class BookingCreatedEmailListener
{
    public function __construct(
        private readonly \Psr\Log\LoggerInterface $logger
    ) {}

    public function __invoke(BookingCreatedEvent $event): void
    {
        // In real implementation, this would send an email
        // For now, just log it
        $this->logger->info('Sending booking confirmation email', [
            'booking_id' => $event->bookingId->value(),
            'guest_id' => $event->guestId->value(),
        ]);
    }
}

