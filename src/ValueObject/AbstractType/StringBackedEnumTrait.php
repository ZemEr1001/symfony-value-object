<?php

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use ReflectionClass;
use Stringable;
use TypeError;
use ValueError;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\DefaultNameResolver;

trait StringBackedEnumTrait
{
    use DefaultNameResolver;

    /**
     * @throws ValueObjectCreateException - в случае если невозможно создать из переданного значения
     */
    public static function fromMixed(mixed $value): self
    {
        $description = '"' . static::getDomainName() . '" должно быть одним из значений: ' . implode(', ', array_map(fn($item) => (string)$item->value, self::cases()));

        $exception = new ValueObjectCreateException(
            message: '"' . static::getName() . '" MUST BE on of: ' . implode(', ', array_map(fn($item) => $item->value, self::cases())) . '.',
            description: $description,
            fieldName: static::getDomainName(),
            value: $value,
        );

        if (is_scalar($value) || $value instanceof Stringable) {
            try {
                return self::from((string) $value);
            } catch (TypeError|ValueError) {
                throw $exception;
            }
        }

        throw $exception;
    }

    public static function tryFromMixed(mixed $value): ?self
    {
        try {
            return self::fromMixed($value);
        } catch (ValueObjectCreateException) {
        }

        return null;
    }

    protected static function getName(): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', new ReflectionClass(static::class)->getShortName()));
    }

    protected static function getDomainName(): string
    {
        if (defined(static::class . '::DOMAIN_NAME')) {
            return constant(static::class . '::DOMAIN_NAME');
        }
        return static::getName();
    }

}
