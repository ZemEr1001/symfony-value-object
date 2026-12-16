<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\AbstractTypes;

use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use PHPUnit\Framework\TestCase;

final class NonEmptyStringTest extends TestCase
{
    public function testFromTrimsValue(): void
    {
        $name = Name::from('  Alice  ');

        $this->assertSame('Alice', $name->toScalar());
        $this->assertSame('Alice', (string) $name);
        $this->assertSame('"Alice"', json_encode($name));
    }

    public function testFromRejectsEmptyString(): void
    {
        $this->expectException(ValueObjectCreateException::class);

        Name::from('   ');
    }

    public function testTryFromReturnsNullForInvalidValue(): void
    {
        $this->assertNull(Name::tryFrom(''));
        $this->assertNull(Name::tryFrom(null));
    }
}
