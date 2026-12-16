<?php

namespace ZemEr1001\ValueObject;

interface EnumTryCreateFromMixed
{
    public static function tryFromMixed(mixed $value): ?self;
}
