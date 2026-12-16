<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use DateTimeImmutable;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Override;
use Throwable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToDateTimeImmutable;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToTimestamp;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromDateTime;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromTimestamp;

/**
 * Универсальный тип Doctrine для Даты и время
 */
final class DateTimeValueObjectType extends Type
{
    public const string DATE_TIME_FORMAT = 'Y-m-d H:i:s.uP';

    /**
     * @param class-string<ConvertToScalar&CreateFrom> $valueObjectClass
     */
    public function __construct(
        public readonly string $valueObjectClass,
        private readonly string $typeName,
        ?string $dbType = null,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'TIMESTAMP(3) WITH TIME ZONE';
    }

    /**
     * @param T $value
     *
     * @return (T is null ? null : string)
     *
     * @template T
     */
    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return $value;
        }

        if (!is_object($value)) {
            throw new DoctrineValueObjectBundleException('Value must be an object. Received: ' . var_export($value, true));
        }

        $dateTime = $this->toDateTime($value);

        if ($dateTime instanceof DateTimeImmutable) {
            return $dateTime->format(self::DATE_TIME_FORMAT);
        }

        throw InvalidType::new(
            $value,
            static::class,
            ['null', DateConvertToDateTimeImmutable::class, DateConvertToString::class, DateConvertToTimestamp::class],
        );
    }

    private function toDateTime(object $value): ?DateTimeImmutable
    {
        if (is_a($value, DateConvertToDateTimeImmutable::class)) {
            return $value->toDateTime();
        }

        if (is_a($value, DateConvertToString::class)) {
            return DateTimeImmutable::createFromFormat(self::DATE_TIME_FORMAT, $value->toString(self::DATE_TIME_FORMAT));
        }

        if (is_a($value, DateConvertToTimestamp::class)) {
            return  DateTimeImmutable::createFromTimestamp($value->toTimestamp());
        }

        return null;
    }

    /**
     * @param T $value
     *
     * @return DateTimeImmutable
     * @template T
     */
    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?object
    {
        if ($value === null) {
            return $value;
        }
        try {
            $dateTime = $value instanceof DateTimeImmutable
                ? $value
                : DateTimeImmutable::createFromFormat(self::DATE_TIME_FORMAT, $value);

            if ($dateTime === false) {
                $dateTime = new DateTimeImmutable($value);
            }

            if ($dateTime !== false) {
                return $this->createFrom($dateTime);
            }
        } catch (Throwable $e) {
            throw InvalidFormat::new(
                $value,
                static::class,
                $platform->getDateTimeFormatString(),
                $e,
            );
        }

        throw InvalidFormat::new(
            $value,
            static::class,
            $platform->getDateTimeFormatString(),
        );
    }

    private function createFrom(DateTimeImmutable $dateTime): object
    {
        $result = null;

        if (is_a(object_or_class: $this->valueObjectClass, class: DateTryCreateFromDateTime::class, allow_string: true)) {
            $result = $this->valueObjectClass::tryFromDateTime($dateTime);
        }
        if ($result === null && is_a(object_or_class: $this->valueObjectClass, class: DateTryCreateFromString::class, allow_string: true)) {
            $result = $this->valueObjectClass::tryFromString($dateTime->format(self::DATE_TIME_FORMAT), self::DATE_TIME_FORMAT);
        }
        if ($result === null && is_a(object_or_class: $this->valueObjectClass, class: DateTryCreateFromTimestamp::class, allow_string: true)) {
            $result = $this->valueObjectClass::tryFromTimestamp($dateTime->getTimestamp());
        }

        if ($result === null) {
            throw new DoctrineValueObjectBundleException('Failed to create '. $this->valueObjectClass. ' from '. $dateTime->format(self::DATE_TIME_FORMAT));
        }

        return $result;
    }

    #[Override]
    public function getMappedDatabaseTypes(AbstractPlatform $platform): array
    {
        return [$this->typeName => $this->typeName];
    }


}
