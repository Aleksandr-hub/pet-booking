<?php

declare(strict_types=1);

namespace App\Domain\Booking\Service;

use App\Domain\Booking\ValueObject\BookingExtra;
use App\Domain\Booking\ValueObject\BookingPriceBreakdown;
use App\Domain\Shared\ValueObject\Money;

final class BookingPriceCalculator
{
    /**
     * @param BookingExtra[] $extras
     */
    public function calculate(Money $basePrice, array $extras): BookingPriceBreakdown
    {
        $extrasTotal = $this->sumExtras($basePrice->currency(), $extras);

        return BookingPriceBreakdown::compose($basePrice, $extrasTotal);
    }

    /**
     * @param BookingExtra[] $extras
     */
    private function sumExtras(string $currency, array $extras): Money
    {
        $total = Money::zero($currency);

        foreach ($extras as $extra) {
            if (!$extra instanceof BookingExtra) {
                continue;
            }

            $total = $total->add($extra->price());
        }

        return $total;
    }
}

