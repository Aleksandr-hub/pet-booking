<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use App\Domain\Shared\ValueObject\Money;

final readonly class BookingPriceBreakdown
{
    private Money $basePrice;
    private Money $extrasTotal;
    private Money $total;

    private function __construct(Money $basePrice, Money $extrasTotal, Money $total)
    {
        $this->basePrice = $basePrice;
        $this->extrasTotal = $extrasTotal;
        $this->total = $total;
    }

    public static function compose(Money $basePrice, Money $extrasTotal): self
    {
        $total = $basePrice->add($extrasTotal);

        return new self($basePrice, $extrasTotal, $total);
    }

    public function basePrice(): Money
    {
        return $this->basePrice;
    }

    public function extrasTotal(): Money
    {
        return $this->extrasTotal;
    }

    public function total(): Money
    {
        return $this->total;
    }
}

