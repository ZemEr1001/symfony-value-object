<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\AbstractTypes;

use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Validator;
use Stringable;

abstract readonly class LengthLimitString extends NonEmptyString
{
    public const int LENGTH_LIMIT = PHP_INT_MAX;

    /**
     * @inheritDoc
     */
    protected static function validators(): array
    {
        return parent::validators() + [
            new Validator(
                message:  'MUST BE less than "' . static::LENGTH_LIMIT . '" string length.',
                description: 'должно быть строкой с длиной не более "' . static::LENGTH_LIMIT . '" символов.',
                validator: fn (mixed $value) => (is_scalar($value) || $value instanceof Stringable) && mb_strlen(trim((string) $value)) <= static::LENGTH_LIMIT
            )
        ];
    }
}
