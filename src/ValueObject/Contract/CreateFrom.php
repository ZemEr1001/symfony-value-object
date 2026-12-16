<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

interface CreateFrom
{
    public static function from(mixed $value): self;
}
