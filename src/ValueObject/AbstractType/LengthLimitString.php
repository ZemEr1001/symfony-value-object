<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use Stringable;
use ZemEr1001\ValueObject\ValueObject\Validator;

abstract readonly class LengthLimitString extends NonEmptyString
{
    public const int LENGTH_LIMIT = PHP_INT_MAX;

    /**
     * @inheritDoc
     */
    public static function validators(): iterable
    {
        yield from parent::validators();
        yield 'length limit' => [
            new Validator(
                message:  'MUST BE less than "' . static::LENGTH_LIMIT . '" string length.',
                description: 'должно быть строкой с длиной не более "' . static::LENGTH_LIMIT . '" символов.',
                validator: fn (mixed $value) => (is_scalar($value) || $value instanceof Stringable) && mb_strlen(trim((string) $value)) <= static::LENGTH_LIMIT
            )
        ];
    }
}
