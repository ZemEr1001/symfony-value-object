<?php

namespace ZemEr1001\ValueObject;

interface TryCreateFrom
{
    public static function tryFrom(mixed $value): ?self;
}
