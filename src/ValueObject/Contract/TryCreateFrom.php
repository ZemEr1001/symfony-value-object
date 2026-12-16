<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

interface TryCreateFrom
{
    /**
     * Попытка создать VO из переданого объекта в случае неудачи вернет `null`
     */
    public static function tryFrom(mixed $value): ?self;
}
