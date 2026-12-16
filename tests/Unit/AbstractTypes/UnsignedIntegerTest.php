<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\AbstractTypes;

use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Count;
use PHPUnit\Framework\TestCase;

final class UnsignedIntegerTest extends TestCase
{
    public function testFromNumericString(): void
    {
        $count = Count::from('42');

        $this->assertSame(42, $count->toScalar());
        $this->assertSame('42', (string) $count);
    }

    public function testFromRejectsNegativeValue(): void
    {
        $this->expectException(ValueObjectCreateException::class);

        Count::from(-1);
    }

    public function testTryFromRejectsNonNumericValue(): void
    {
        $this->assertNull(Count::tryFrom('abc'));
    }
}
