<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use ReflectionClass;
use Throwable;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToDateTimeImmutable;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToTimestamp;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateCreateFromString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromDateTime;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromTimestamp;
use ZemEr1001\ValueObject\ValueObject\Contract\TryCreateFrom;

abstract readonly class AbstractDateTime implements
    TryCreateFrom,
    CreateFrom,
    DateTryCreateFromTimestamp,
    DateCreateFromString,
    DateTryCreateFromString,
    DateTryCreateFromDateTime,
    DateConvertToDateTimeImmutable,
    DateConvertToString,
    DateConvertToTimestamp
{
    protected DateTimeImmutable $value;

    public function __construct(DateTimeImmutable $value)
    {
        $this->value = $value;
    }

    public function toTimestamp(): int
    {
        return $this->value->getTimestamp();
    }

    public function toDateTime(): DateTimeImmutable
    {
        return $this->value;
    }

    public function toString(string $format = 'Y-m-d H:i:s'): string
    {
        return $this->value->format($format);
    }

    /**
     * Попытка создать объект из переданого значения, в случае неудачи выбросит исключение
     *
     * @throws ValueObjectCreateException - в случае если передан НЕ объект DateTimeInterface или дата меньше 01.01.1970
     */
    public static function from(mixed $value): static
    {
        if ($value instanceof DateTimeInterface) {
            if ($value > new DateTimeImmutable('1970-01-01 00:00:00')) {
                return new static(DateTimeImmutable::createFromInterface($value));
            }

            throw new ValueObjectCreateException(
                message: '"' . static::getName() . '" MUST BE grater than 01.01.1970',
                description: '"' . static::getDomainName() . '" должно быть больше 01.01.1970.',
                fieldName: static::getDomainName(),
                value: $value,
            );
        }

        throw new ValueObjectCreateException(
            message: '"' . static::getName() . '" MUST BE instance of DateTimeInterface',
            description: '"' . static::getDomainName() . '" должно быть экземпляром датой.',
            fieldName: static::getDomainName(),
            value: $value,
        );
    }

    /**
     * @throws ValueObjectCreateException - в случае не удачного парсинга даты
     */
    public static function fromString(string $value, string|array $format = 'Y-m-d H:i:s'): static
    {
        $formats = is_string($format) ? [$format] : $format;
        foreach ($formats as $availableFormat) {
            $dateTime = DateTimeImmutable::createFromFormat($availableFormat, $value);
            if ($dateTime) {
                break;
            }
        }

        if ($dateTime === false) {
            throw new ValueObjectCreateException(
                message: 'Can`t create "' . static::getName() . '" from: "' . $value . '" with format: "' . json_encode($formats) . '".',
                description: 'Не удалось создать "' . static::getDomainName() . '" из: "' . $value . '" с форматом: "' . json_encode($formats) . '".',
                fieldName: static::getDomainName(),
                value: $value,
            );
        }

        return self::from($dateTime);
    }

    /**
     * Попытка создать объект из переданого значения, в случае неудачи вернет `null`
     *
     * @param mixed $value
     */
    public static function tryFromString(string $value, string $format = 'Y-m-d H:i:s'): ?static
    {
        try {
            return self::fromString($value, $format);
        } catch (ValueObjectCreateException) {
        }

        return null;
    }

    public static function tryFromTimestamp(int|float|null $value): ?static
    {
        if (!$value) {
            return null;
        }

        try {
            return self::from(DateTimeImmutable::createFromTimestamp($value)->setTimezone(new DateTimeZone(date_default_timezone_get())));
        } catch (ValueObjectCreateException) {
            return null;
        }
    }

    public static function tryFromDateTime(?DateTimeInterface $value): ?static
    {
        if (!$value instanceof DateTimeInterface) {
            return null;
        }

        try {
            return self::from($value);
        } catch (ValueObjectCreateException) {
            return null;
        }
    }

    public static function tryFrom(mixed $value): ?static
    {
        if ($value instanceof DateTimeInterface && ($result = static::tryFromDateTime($value))) {
            return $result;
        }

        if ((is_int($value) || is_float($value)) && ($result = static::tryFromTimestamp($value))) {
            return $result;
        }

        if (is_string($value) && $result = static::tryFromString($value)) {
            return $result;
        }

        try {
            return static::tryFromDateTime(new DateTimeImmutable($value));
        } catch (Throwable) {
            return null;
        }
    }

    protected static function getName(): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', new ReflectionClass(static::class)->getShortName()));
    }

    public static function getDomainName(): string
    {
        if (defined(static::class . '::DOMAIN_NAME')) {
            return constant(static::class . '::DOMAIN_NAME');
        }
        return static::getName();
    }
}
