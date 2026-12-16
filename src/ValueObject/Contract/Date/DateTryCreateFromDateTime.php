<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Date;

use DateTimeInterface;

interface DateTryCreateFromDateTime
{
    public static function tryFromDateTime(DateTimeInterface $value): ?self;
}
