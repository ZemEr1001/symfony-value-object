<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Enum;

interface EnumCreateFromMixed
{
    public static function fromMixed(mixed $value): ?self;
}
