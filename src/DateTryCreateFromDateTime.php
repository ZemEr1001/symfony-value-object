<?php

namespace ZemEr1001\ValueObject;

use DateTimeInterface;

interface DateTryCreateFromDateTime
{
    public static function tryFromDateTime(DateTimeInterface $value): ?self;
}
