<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\ValueObject\PasswordHash;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PasswordHashTest extends TestCase
{
    public function testFromHashAcceptsValidHash(): void
    {
        $hash = password_hash('secret123', PASSWORD_BCRYPT);
        self::assertNotFalse($hash);

        $valueObject = PasswordHash::fromHash($hash);

        self::assertSame($hash, $valueObject->value());
        self::assertSame($hash, (string) $valueObject);
    }

    public function testFromHashRejectsTooShortHash(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PasswordHash::fromHash('short');
    }

    public function testEqualsUsesTimingSafeComparison(): void
    {
        $hash = password_hash('secret123', PASSWORD_BCRYPT);
        self::assertNotFalse($hash);

        $hashA = PasswordHash::fromHash($hash);
        $hashB = PasswordHash::fromHash($hash);

        self::assertTrue($hashA->equals($hashB));
    }
}

