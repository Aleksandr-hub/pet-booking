<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\ValueObject\Email;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testItCreatesEmailFromString(): void
    {
        $email = Email::fromString('USER@example.com ');

        self::assertSame('user@example.com', $email->value());
        self::assertSame('user@example.com', (string) $email);
    }

    public function testItRejectsInvalidEmail(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Email::fromString('invalid-email');
    }

    public function testEqualsReturnsTrueForSameValue(): void
    {
        $emailA = Email::fromString('user@example.com');
        $emailB = Email::fromString('user@example.com');

        self::assertTrue($emailA->equals($emailB));
    }

    public function testEqualsReturnsFalseForDifferentValues(): void
    {
        $emailA = Email::fromString('user@example.com');
        $emailB = Email::fromString('other@example.com');

        self::assertFalse($emailA->equals($emailB));
    }
}

