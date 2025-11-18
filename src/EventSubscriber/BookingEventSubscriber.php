<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use App\Domain\Booking\Event\BookingCreatedEvent;
use App\Domain\Booking\Event\BookingConfirmedEvent;
use App\Domain\Booking\Event\BookingCancelledEvent;
use App\Application\Booking\Port\BookingEventPublisherInterface;

/**
 * Example of EventSubscriber - multiple events, grouped by domain.
 *
 * This subscriber handles all booking-related events:
 * - Logging (high priority)
 * - Publishing to message broker (medium priority)
 * - Statistics updates (low priority)
 *
 * Uses EventSubscriber because:
 * - Multiple events (Created, Confirmed, Cancelled)
 * - Need to control priorities
 * - Logical grouping by domain (Booking)
 */
final class BookingEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly BookingEventPublisherInterface $eventPublisher,
        private readonly \Psr\Log\LoggerInterface $logger
    ) {}

    /**
     * Define which events this subscriber listens to and their priorities.
     *
     * Priority rules:
     * - Higher number = executes FIRST
     * - Lower number = executes LATER
     * - Default priority = 0
     *
     * @return array<string, string|array<int, string|int>>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            // BookingCreatedEvent: multiple handlers with different priorities
            BookingCreatedEvent::class => [
                ['logBookingCreated', 20],      // Execute FIRST (high priority)
                ['publishBookingCreated', 10],  // Execute SECOND (medium priority)
                ['updateBookingStats', 0],      // Execute THIRD (default priority)
            ],
            // BookingConfirmedEvent: single handler
            BookingConfirmedEvent::class => 'onBookingConfirmed',
            // BookingCancelledEvent: single handler with low priority
            BookingCancelledEvent::class => ['onBookingCancelled', -10],
        ];
    }

    /**
     * High priority: Log booking creation first.
     */
    public function logBookingCreated(BookingCreatedEvent $event): void
    {
        $this->logger->info('Booking created', [
            'booking_id' => $event->bookingId->value(),
            'hotel_id' => $event->hotelId->value(),
            'guest_id' => $event->guestId->value(),
        ]);
    }

    /**
     * Medium priority: Publish event to message broker (Kafka/RabbitMQ).
     *
     * Note: This is a simplified example. In real implementation, you would:
     * 1. Load the Booking entity from repository
     * 2. Call publishBookingCreated() with the entity
     * 3. Or extend the interface to support event-based publishing
     */
    public function publishBookingCreated(BookingCreatedEvent $event): void
    {
        // For now, just log it. In real implementation, load Booking and call:
        // $this->eventPublisher->publishBookingCreated($booking);
        $this->logger->info('Publishing booking.created event', [
            'booking_id' => $event->bookingId->value(),
            'hotel_id' => $event->hotelId->value(),
            'guest_id' => $event->guestId->value(),
        ]);
    }

    /**
     * Low priority: Update statistics (non-critical, can be done last).
     */
    public function updateBookingStats(BookingCreatedEvent $event): void
    {
        // In real implementation, this would update statistics
        $this->logger->debug('Updating booking statistics', [
            'booking_id' => $event->bookingId->value(),
        ]);
    }

    /**
     * Handle booking confirmation.
     */
    public function onBookingConfirmed(BookingConfirmedEvent $event): void
    {
        $this->logger->info('Booking confirmed', [
            'booking_id' => $event->bookingId->value(),
        ]);

        // In real implementation, load Booking and publish event
        // $booking = $this->bookingRepository->findById($event->bookingId);
        // $this->eventPublisher->publishBookingConfirmed($booking);
    }

    /**
     * Handle booking cancellation (low priority - cleanup operations).
     */
    public function onBookingCancelled(BookingCancelledEvent $event): void
    {
        $this->logger->info('Booking cancelled', [
            'booking_id' => $event->bookingId->value(),
        ]);

        // In real implementation, load Booking and publish event
        // $booking = $this->bookingRepository->findById($event->bookingId);
        // $this->eventPublisher->publishBookingCancelled($booking);
    }
}

