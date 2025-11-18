<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObject;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Inclusive-exclusive date range [start, end).
 */
final readonly class DateRange
{
    private DateTimeImmutable $start;
    private DateTimeImmutable $end;

    private function __construct(DateTimeImmutable $start, DateTimeImmutable $end)
    {
        if ($end <= $start) {
            throw new InvalidArgumentException('End date must be greater than start date.');
        }

        $this->start = $start;
        $this->end = $end;
    }

    public static function between(DateTimeImmutable $start, DateTimeImmutable $end): self
    {
        return new self($start, $end);
    }

    public function start(): DateTimeImmutable
    {
        return $this->start;
    }

    public function end(): DateTimeImmutable
    {
        return $this->end;
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function durationInDays(): int
    {
        $interval = $this->end->diff($this->start);

        return (int) $interval->format('%a');
    }

    /**
     * @return DatePeriod
     */
    public function iterateDays(): DatePeriod
    {
        return new DatePeriod($this->start, new DateInterval('P1D'), $this->end);
    }
}

