<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Fixture\ValueObject;

use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractTypedList;

final class TypedNames extends AbstractTypedList
{
    public static function getElementClass(): string
    {
        return Name::class;
    }
}
