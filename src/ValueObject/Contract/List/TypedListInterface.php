<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\Contract\List;

interface TypedListInterface
{
    public static function getElementClass(): string;
}
