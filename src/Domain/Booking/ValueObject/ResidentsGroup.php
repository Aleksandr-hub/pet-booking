<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use InvalidArgumentException;

final readonly class ResidentsGroup
{
    private int $adults;
    /** @var int[] */
    private array $childrenAges;

    /**
     * @param int[] $childrenAges
     */
    private function __construct(int $adults, array $childrenAges)
    {
        if ($adults <= 0) {
            throw new InvalidArgumentException('At least one adult is required.');
        }

        foreach ($childrenAges as $age) {
            if (!is_int($age) || $age < 0) {
                throw new InvalidArgumentException('Children ages must be non-negative integers.');
            }
        }

        $this->adults = $adults;
        $this->childrenAges = array_values($childrenAges);
    }

    /**
     * @param int[] $childrenAges
     */
    public static function fromAdultsAndChildren(int $adults, array $childrenAges = []): self
    {
        return new self($adults, $childrenAges);
    }

    public function adults(): int
    {
        return $this->adults;
    }

    /**
     * @return int[]
     */
    public function childrenAges(): array
    {
        return $this->childrenAges;
    }

    public function totalGuests(): int
    {
        return $this->adults + count($this->childrenAges);
    }
}

