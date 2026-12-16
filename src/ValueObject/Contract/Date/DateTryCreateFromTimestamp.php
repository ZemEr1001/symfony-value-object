<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Date;

interface DateTryCreateFromTimestamp
{
    public static function tryFromTimestamp(int|float|null $value): ?self;
}
