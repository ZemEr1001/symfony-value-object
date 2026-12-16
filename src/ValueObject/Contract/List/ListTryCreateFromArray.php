<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\List;

interface ListTryCreateFromArray
{
    public static function tryFromArray(mixed $values): ?self;
}
