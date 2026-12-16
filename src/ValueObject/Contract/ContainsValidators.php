<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

use ZemEr1001\ValueObject\ValueObject\Validator;

interface ContainsValidators
{
    /**
     * @return iterable<Validator>
     */
    public static function validators(): iterable;
}