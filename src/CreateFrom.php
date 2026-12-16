<?php

namespace ZemEr1001\ValueObject;

interface CreateFrom
{
    public static function from(mixed $value): self;
}
