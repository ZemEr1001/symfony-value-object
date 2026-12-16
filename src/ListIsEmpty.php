<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject;

interface ListIsEmpty
{
    /**
     * Проверяет не пустой ли массив
     *
     * @return bool
     */
    public function isEmpty(): bool;

}
