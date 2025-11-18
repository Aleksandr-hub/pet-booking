<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Booking\Entity\Booking as DomainBooking;
use App\Domain\Booking\Repository\BookingRepositoryInterface;
use App\Domain\Booking\ValueObject\BookingId;
use App\Infrastructure\Doctrine\Entity\Booking as DoctrineBooking;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineBookingRepository implements BookingRepositoryInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): BookingId
    {
        return BookingId::generate();
    }

    public function save(DomainBooking $booking): void
    {
        $entity = $this->entityManager->find(DoctrineBooking::class, $booking->id()->value());

        if ($entity === null) {
            $entity = DoctrineBooking::fromDomain($booking);
            $this->entityManager->persist($entity);
        } else {
            $entity->applyDomain($booking);
        }

        $this->entityManager->flush();
    }

    public function findById(BookingId $id): ?DomainBooking
    {
        $entity = $this->entityManager->find(DoctrineBooking::class, $id->value());

        return $entity?->toDomain();
    }
}

