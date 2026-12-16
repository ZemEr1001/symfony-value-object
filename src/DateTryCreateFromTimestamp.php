<?php

namespace ZemEr1001\ValueObject;

interface DateTryCreateFromTimestamp
{
    public static function tryFromTimestamp(int|float|null $value): ?self;
}
