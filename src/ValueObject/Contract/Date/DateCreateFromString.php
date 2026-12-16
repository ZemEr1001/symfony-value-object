<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Date;

interface DateCreateFromString
{
    public static function fromString(string $value, string $format = 'Y-m-d H:i:s'): ?self;
}
