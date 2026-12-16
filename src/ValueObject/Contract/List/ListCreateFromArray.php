<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\List;

interface ListCreateFromArray
{
    public static function fromArray(mixed $values): self;
}
