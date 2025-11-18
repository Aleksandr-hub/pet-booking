<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

enum BookingSource: string
{
    case GuestApp = 'guest_app';
    case BookingButton = 'booking_button';
    case Website = 'website';
    case Channel = 'channel';
    case Manual = 'manual';

    public static function fromString(string $value): self
    {
        return match (strtolower($value)) {
            'guest_app' => self::GuestApp,
            'booking_button' => self::BookingButton,
            'website' => self::Website,
            'channel' => self::Channel,
            'manual' => self::Manual,
            default => throw new \InvalidArgumentException(sprintf('Unknown booking source "%s".', $value)),
        };
    }
}

