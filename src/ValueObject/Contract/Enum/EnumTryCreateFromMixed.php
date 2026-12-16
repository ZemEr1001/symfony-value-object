<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Enum;

interface EnumTryCreateFromMixed
{
    public static function tryFromMixed(mixed $value): ?self;
}
