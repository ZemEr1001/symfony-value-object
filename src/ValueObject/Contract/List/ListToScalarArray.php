<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\Contract\List;

interface ListToScalarArray
{
    /**
     * Возвращает массив только скаларных значений
     *
     * @return array
     */
    public function toScalarArray(): array;

}
