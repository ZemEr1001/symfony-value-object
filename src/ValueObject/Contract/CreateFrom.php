<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract;

use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;

interface CreateFrom
{
    /**
     * Создать VO из переданного значения, в случае если значение не валидно выбросит исключение
     *
     * @param mixed $value
     * @return self
     * @throws ValueObjectCreateException
     */
    public static function from(mixed $value): self;
}
