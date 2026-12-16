<?php

namespace ZemEr1001\ValueObject;

interface ConvertToScalar
{
    public function toScalar(): int|bool|float|string|array|null;
}
