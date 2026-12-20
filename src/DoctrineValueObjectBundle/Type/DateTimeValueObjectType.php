<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Override;
use Throwable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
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
 * Универсальный тип Doctrine для Даты и время.
 *
 * По умолчанию использует платформенный тип даты со временем и часовым поясом
 * (datetimetz_immutable), либо явно заданный тип Doctrine DBAL.
 * SQL-декларация и форматы преобразования берутся из текущей платформы БД.
 */
final class DateTimeValueObjectType extends Type
{
    use DelegatesToDoctrineType;

    public const string DATE_TIME_FORMAT = 'Y-m-d H:i:s.uP';

    private readonly ?string $dbType;

    private ?Type $underlyingType = null;

    /**
     * @param class-string<ConvertToScalar&CreateFrom> $valueObjectClass
     */
    public function __construct(
        public readonly string $valueObjectClass,
        private readonly string $typeName,
        DbType|string|null $dbType = null,
    ) {
        $this->dbType = $dbType instanceof DbType ? $dbType->value : $dbType;
    }

    /**
     * @param T $value
     *
     * @return (T is null ? null : mixed)
     *
     * @template T
     */
    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return $value;
        }

        if (!is_object($value)) {
            throw new DoctrineValueObjectBundleException('Value must be an object. Received: ' . var_export($value, true));
        }

        $dateTime = $this->toDateTime($value);

        if ($dateTime instanceof DateTimeImmutable) {
            return $this->convertDateTimeToDatabaseValue($dateTime, $platform);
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
            $stringValue = $value->toString(self::DATE_TIME_FORMAT);
            $dateTime = DateTimeImmutable::createFromFormat(self::DATE_TIME_FORMAT, $stringValue);

            if ($dateTime !== false) {
                return $dateTime;
            }

            try {
                return new DateTimeImmutable($stringValue);
            } catch (Throwable) {
                return null;
            }
        }

        if (is_a($value, DateConvertToTimestamp::class)) {
            return DateTimeImmutable::createFromTimestamp($value->toTimestamp());
        }

        return null;
    }

    private function convertDateTimeToDatabaseValue(DateTimeImmutable $dateTime, AbstractPlatform $platform): mixed
    {
        $dbType = $this->resolveDbTypeName();

        if ($this->getPlatformDateTimeFormat($platform) !== null) {
            return $this->getUnderlyingType()->convertToDatabaseValue($dateTime, $platform);
        }

        if ($this->isKnownDateTimeType($dbType)) {
            if ($this->isUtcType($dbType)) {
                $dateTime = $dateTime->setTimezone(new DateTimeZone('UTC'));
            }

            return $dateTime->format($this->getFallbackFormat($dbType));
        }

        return $this->getUnderlyingType()->convertToDatabaseValue($dateTime, $platform);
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
            $dateTime = $this->convertToDateTime($value, $platform);

            return $this->createFrom($dateTime);
        } catch (Throwable $e) {
            throw InvalidFormat::new(
                $value,
                static::class,
                $this->getExpectedFormat($platform),
                $e,
            );
        }
    }

    private function convertToDateTime(mixed $value, AbstractPlatform $platform): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        $dbType = $this->resolveDbTypeName();

        if ($this->getPlatformDateTimeFormat($platform) !== null) {
            try {
                $converted = $this->getUnderlyingType()->convertToPHPValue($value, $platform);

                if ($converted instanceof DateTimeInterface) {
                    return DateTimeImmutable::createFromInterface($converted);
                }
            } catch (Throwable) {
                // Ниже пробуем разобрать значение универсальными форматами.
            }
        } elseif (!$this->isKnownDateTimeType($dbType)) {
            $converted = $this->getUnderlyingType()->convertToPHPValue($value, $platform);

            if ($converted instanceof DateTimeInterface) {
                return DateTimeImmutable::createFromInterface($converted);
            }
        }

        if (is_int($value) || is_float($value)) {
            return DateTimeImmutable::createFromTimestamp($value);
        }

        $stringValue = (string) $value;

        foreach ($this->getParseFormats($platform, $dbType) as $parseFormat) {
            $parsed = DateTimeImmutable::createFromFormat($parseFormat, $stringValue);

            if ($parsed !== false) {
                return $parsed;
            }
        }

        return new DateTimeImmutable($stringValue);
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
        return [$this->typeName];
    }

    protected function getUnderlyingType(): Type
    {
        return $this->underlyingType ??= Type::getType($this->resolveDbTypeName());
    }

    private function resolveDbTypeName(): string
    {
        return $this->dbType ?? Types::DATETIMETZ_IMMUTABLE;
    }

    private function getPlatformDateTimeFormat(AbstractPlatform $platform): ?string
    {
        $dbType = $this->resolveDbTypeName();

        $format = match (true) {
            $this->isDateType($dbType) => $platform->getDateFormatString(),
            $this->isTimeType($dbType) => $platform->getTimeFormatString(),
            $this->isDateTimeTzType($dbType) => $platform->getDateTimeTzFormatString(),
            $this->isDateTimeType($dbType) => $platform->getDateTimeFormatString(),
            default => null,
        };

        return $format !== null && $format !== '' ? $format : null;
    }

    private function getFallbackFormat(string $dbType): string
    {
        return match (true) {
            $this->isDateType($dbType) => 'Y-m-d',
            $this->isTimeType($dbType) => 'H:i:s',
            default => self::DATE_TIME_FORMAT,
        };
    }

    private function getExpectedFormat(AbstractPlatform $platform): string
    {
        return $this->getPlatformDateTimeFormat($platform)
            ?? $this->getFallbackFormat($this->resolveDbTypeName());
    }

    /**
     * @return list<string>
     */
    private function getParseFormats(AbstractPlatform $platform, string $dbType): array
    {
        $formats = [];

        $platformFormat = $this->getPlatformDateTimeFormat($platform);
        if ($platformFormat !== null) {
            $formats[] = $platformFormat;
        }

        $formats[] = self::DATE_TIME_FORMAT;

        if ($this->isDateType($dbType)) {
            $formats[] = $platform->getDateFormatString();
            $formats[] = 'Y-m-d';
        } elseif ($this->isTimeType($dbType)) {
            $formats[] = $platform->getTimeFormatString();
            $formats[] = 'H:i:s';
        } else {
            $formats[] = $platform->getDateTimeFormatString();
            $formats[] = 'Y-m-d H:i:s.u';
            $formats[] = 'Y-m-d H:i:s';
        }

        return array_values(array_unique(array_filter(
            $formats,
            static fn (string $format): bool => $format !== ''
        )));
    }

    private function isKnownDateTimeType(string $dbType): bool
    {
        return $this->isDateType($dbType)
            || $this->isTimeType($dbType)
            || $this->isDateTimeType($dbType)
            || $this->isDateTimeTzType($dbType);
    }

    private function isDateType(string $dbType): bool
    {
        return in_array($dbType, [Types::DATE_IMMUTABLE, Types::DATE_MUTABLE], true);
    }

    private function isTimeType(string $dbType): bool
    {
        return in_array($dbType, [Types::TIME_IMMUTABLE, Types::TIME_MUTABLE], true);
    }

    private function isDateTimeTzType(string $dbType): bool
    {
        return in_array($dbType, [Types::DATETIMETZ_IMMUTABLE, Types::DATETIMETZ_MUTABLE], true);
    }

    private function isDateTimeType(string $dbType): bool
    {
        return in_array($dbType, [
            Types::DATETIME_IMMUTABLE,
            Types::DATETIME_MUTABLE,
            Types::DATETIME_UTC_IMMUTABLE,
            Types::DATETIME_UTC_MUTABLE,
        ], true);
    }

    private function isUtcType(string $dbType): bool
    {
        return in_array($dbType, [Types::DATETIME_UTC_IMMUTABLE, Types::DATETIME_UTC_MUTABLE], true);
    }
}
