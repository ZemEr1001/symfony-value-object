<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

interface ConvertToScalar
{
    public function toScalar(): int|bool|float|string|array|null;
}
