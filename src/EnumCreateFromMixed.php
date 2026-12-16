<?php

namespace ZemEr1001\ValueObject;

interface EnumCreateFromMixed
{
    public static function fromMixed(mixed $value): ?self;
}
