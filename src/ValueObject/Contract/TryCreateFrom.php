<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

interface TryCreateFrom
{
    public static function tryFrom(mixed $value): ?self;
}
