<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\AbstractTypes;

use DateTimeImmutable;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use PHPUnit\Framework\TestCase;

final class AbstractDateTimeTest extends TestCase
{
    public function testFromDateTime(): void
    {
        $dateTime = new DateTimeImmutable('2024-05-01 12:30:00');
        $createdAt = CreatedAt::from($dateTime);

        $this->assertSame('2024-05-01 12:30:00', $createdAt->toString());
        $this->assertSame($dateTime->getTimestamp(), $createdAt->toTimestamp());
        $this->assertSame('2024-05-01 12:30:00', $createdAt->toDateTime()->format('Y-m-d H:i:s'));
    }

    public function testFromString(): void
    {
        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');

        $this->assertSame('2024-05-01 12:30:00', $createdAt->toString());
    }

    public function testFromRejectsDateBefore1970(): void
    {
        $this->expectException(ValueObjectCreateException::class);

        CreatedAt::from(new DateTimeImmutable('1969-01-01 00:00:00'));
    }

    public function testTryFromTimestamp(): void
    {
        $createdAt = CreatedAt::tryFromTimestamp(1714566600);

        $this->assertNotNull($createdAt);
        $this->assertSame(1714566600, $createdAt->toTimestamp());
        $this->assertNull(CreatedAt::tryFromTimestamp(null));
    }

    public function testTryFromStringReturnsNullOnInvalidFormat(): void
    {
        $this->assertNull(CreatedAt::tryFromString('not-a-date'));
    }
}
