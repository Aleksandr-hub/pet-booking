<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\ValueObject\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UserIdTest extends TestCase
{
    public function testGenerateCreatesValidUuid(): void
    {
        $userId = UserId::generate();

        self::assertNotEmpty($userId->value());
        self::assertMatchesRegularExpression(
            '/^[0-9a-fA-F-]{36}$/',
            $userId->value()
        );
    }

    public function testFromStringRejectsInvalidUuid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UserId::fromString('not-a-uuid');
    }

    public function testEqualsComparesUnderlyingUuid(): void
    {
        $uuid = UserId::generate()->value();

        $idA = UserId::fromString($uuid);
        $idB = UserId::fromString($uuid);

        self::assertTrue($idA->equals($idB));
    }
}

