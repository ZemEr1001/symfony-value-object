<?php

namespace ZemEr1001\ValueObject;

interface ListTryCreateFromArray
{
    public static function tryFromArray(mixed $values): ?self;
}
