<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\Domain\Booking\Event\BookingCreatedEvent;
use App\Domain\Booking\Event\BookingConfirmedEvent;
use App\Domain\Booking\Event\BookingCancelledEvent;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Shared\ValueObject\HotelId;
use App\Domain\Shared\ValueObject\GuestId;
use App\Application\Booking\Port\BookingEventPublisherInterface;
use App\EventSubscriber\BookingEventSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Test demonstrates how EventSubscriber works:
 * - Multiple events in one class
 * - Priority control
 * - Grouping by domain
 */
final class BookingEventSubscriberTest extends TestCase
{
    public function testGetSubscribedEvents(): void
    {
        $events = BookingEventSubscriber::getSubscribedEvents();

        // Should subscribe to multiple events
        $this->assertArrayHasKey(BookingCreatedEvent::class, $events);
        $this->assertArrayHasKey(BookingConfirmedEvent::class, $events);
        $this->assertArrayHasKey(BookingCancelledEvent::class, $events);

        // BookingCreatedEvent should have multiple handlers with priorities
        $bookingCreatedHandlers = $events[BookingCreatedEvent::class];
        $this->assertIsArray($bookingCreatedHandlers);
        $this->assertCount(3, $bookingCreatedHandlers);

        // Check priorities
        $this->assertSame(['logBookingCreated', 20], $bookingCreatedHandlers[0]);
        $this->assertSame(['publishBookingCreated', 10], $bookingCreatedHandlers[1]);
        $this->assertSame(['updateBookingStats', 0], $bookingCreatedHandlers[2]);
    }

    public function testLogBookingCreated(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with('Booking created', $this->callback(function (array $context) {
                return isset($context['booking_id'], $context['hotel_id'], $context['guest_id']);
            }));

        $eventPublisher = $this->createMock(BookingEventPublisherInterface::class);

        $subscriber = new BookingEventSubscriber($eventPublisher, $logger);

        $event = new BookingCreatedEvent(
            BookingId::fromString('123e4567-e89b-12d3-a456-426614174000'),
            HotelId::fromString('123e4567-e89b-12d3-a456-426614174001'),
            GuestId::fromString('123e4567-e89b-12d3-a456-426614174002'),
            new \DateTimeImmutable()
        );

        $subscriber->logBookingCreated($event);
    }

    public function testPublishBookingCreated(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with('Publishing booking.created event', $this->callback(function (array $context) {
                return isset($context['booking_id'], $context['hotel_id'], $context['guest_id']);
            }));

        $eventPublisher = $this->createMock(BookingEventPublisherInterface::class);

        $subscriber = new BookingEventSubscriber($eventPublisher, $logger);

        $event = new BookingCreatedEvent(
            BookingId::fromString('123e4567-e89b-12d3-a456-426614174000'),
            HotelId::fromString('123e4567-e89b-12d3-a456-426614174001'),
            GuestId::fromString('123e4567-e89b-12d3-a456-426614174002'),
            new \DateTimeImmutable()
        );

        $subscriber->publishBookingCreated($event);
    }

    public function testOnBookingConfirmed(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with('Booking confirmed', $this->anything());

        $eventPublisher = $this->createMock(BookingEventPublisherInterface::class);

        $subscriber = new BookingEventSubscriber($eventPublisher, $logger);

        $event = new BookingConfirmedEvent(
            BookingId::fromString('123e4567-e89b-12d3-a456-426614174000')
        );

        $subscriber->onBookingConfirmed($event);
    }
}

