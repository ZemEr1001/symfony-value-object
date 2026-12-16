<?php

namespace ZemEr1001\ValueObject;

interface ListCreateFromArray
{
    public static function fromArray(mixed $values): self;
}
