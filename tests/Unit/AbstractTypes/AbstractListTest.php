<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\AbstractTypes;

use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Names;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\TypedNames;
use PHPUnit\Framework\TestCase;

final class AbstractListTest extends TestCase
{
    public function testFromArrayConvertsItems(): void
    {
        $names = Names::fromArray([' Alice ', 'Bob']);

        $this->assertCount(2, $names);
        $this->assertFalse($names->isEmpty());
        $this->assertSame(['Alice', 'Bob'], $names->toScalarArray());
        $this->assertSame(['Alice', 'Bob'], $names->jsonSerialize());
    }

    public function testTryFromArrayReturnsNullWhenNoValidItems(): void
    {
        $this->assertNull(Names::tryFromArray(['']));
        $this->assertNull(Names::tryFromArray('not iterable'));
    }

    public function testTypedList(): void
    {
        $list = new TypedNames(new Name('Alice'), new Name('Bob'));

        $this->assertCount(2, $list);
        $this->assertSame(Name::class, TypedNames::getElementClass());
        $this->assertFalse($list->isEmpty());
    }
}
