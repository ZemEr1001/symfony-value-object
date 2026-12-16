<?php

namespace ZemEr1001\ValueObject;

interface DateTryCreateFromString
{
    public static function tryFromString(string $value, string $format = 'Y-m-d H:i:s'): ?self;
}
