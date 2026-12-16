<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use JsonSerializable;
use ReflectionClass;
use Stringable;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\TryCreateFrom;
use ZemEr1001\ValueObject\ValueObject\Validator;

abstract readonly class NonEmptyString implements Stringable, ConvertToScalar, CreateFrom, TryCreateFrom, JsonSerializable
{
    protected readonly string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }

    /**
     * @return Validator[]
     */
    protected static function validators(): array
    {
        return [
            new Validator(
                message:  'MUST BE non-empty string.',
                description: 'должно быть не пустой строкой.',
                validator: fn (mixed $value) => (is_scalar($value) || $value instanceof Stringable) &&  trim((string) $value) !== ''
            )
        ];
    }

    public function toScalar(): string
    {
        return $this->value;
    }

    /**
     * @throws ValueObjectCreateException - при попытке создать из пустой строки
     */
    public static function from(mixed $value): static
    {
        foreach (static::validators() as $validator) {
            if (!($validator)($value)) {
                throw new ValueObjectCreateException(
                    message: sprintf('"%s" %s', static::getName(), $validator->message),
                    description: sprintf('"%s" %s', static::getDomainName(), $validator->description),
                    fieldName: static::getDomainName(),
                    value: $value,
                );
            }
        }

        return new static(trim((string) $value));
    }

    public static function tryFrom(mixed $value): ?static
    {
        try {
            return static::from($value);
        } catch (ValueObjectCreateException) {
            return null;
        }
    }

    public static function getDomainName(): string
    {
        if (defined(static::class . '::NAME_RU')) {
            return constant(static::class . '::NAME_RU');
        }
        return static::getName();
    }

    public function __toString(): string
    {
        return $this->value;
    }
    public function jsonSerialize(): mixed
    {
        return (string) $this;
    }

    protected static function getName(): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', new ReflectionClass(static::class)->getShortName()));
    }
}
