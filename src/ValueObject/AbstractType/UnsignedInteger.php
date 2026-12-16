<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use ReflectionClass;
use Stringable;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\Contract\ContainsValidators;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\HasDomainName;
use ZemEr1001\ValueObject\ValueObject\Contract\HasName;
use ZemEr1001\ValueObject\ValueObject\Contract\TryCreateFrom;
use ZemEr1001\ValueObject\ValueObject\DefaultNameResolver;

abstract readonly class UnsignedInteger implements
    ConvertToScalar,
    CreateFrom,
    TryCreateFrom,
    Stringable,
    ContainsValidators,
    HasName,
    HasDomainName
{
    use DefaultNameResolver;

    protected int $value;

    public function __construct(int $value)
    {
        $this->value = $value;
    }

    public function toScalar(): int
    {
        return $this->value;
    }

    public static function validate(mixed $value): bool
    {
        return is_numeric($value) && (int) $value >= 0;
    }

    /**
     * @inheritDoc
     *
     * @throws ValueObjectCreateException - при попытке создать не из числа или из отрицательного числа
     */
    public static function from(mixed $value): static
    {
        if (static::validate($value)) {
            return new static((int) ($value));
        }

        throw new ValueObjectCreateException(
            message: '"' . static::getName() . '" MUST BE a positive integer.',
            description: '"' . static::getDomainName() . '" должно быть неотрицательным целым числом.',
            fieldName: static::getDomainName(),
            value: $value,
        );
    }

    /**
     * @inheritDoc
     */
    public static function tryFrom(mixed $value): ?static
    {
        try {
            return static::from($value);
        } catch (ValueObjectCreateException) {
        }

        return null;
    }

    public function __toString(): string
    {
        return (string)$this->toScalar();
    }
}
