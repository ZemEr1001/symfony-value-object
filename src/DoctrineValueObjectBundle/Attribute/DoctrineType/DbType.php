<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Встроенные типы Doctrine DBAL, которые можно указать для колонки ValueObject.
 *
 * Значения совпадают с именами типов Doctrine DBAL (см. Doctrine\DBAL\Types\Types).
 */
enum DbType: string
{
    case AsciiString = 'ascii_string';
    case Bigint = 'bigint';
    case Binary = 'binary';
    case Blob = 'blob';
    case Boolean = 'boolean';
    case Date = 'date_immutable';
    case DateInterval = 'dateinterval';
    case DateTime = 'datetime_immutable';
    case DateTimeTz = 'datetimetz_immutable';
    case DateTimeUtc = 'datetime_utc_immutable';
    case Decimal = 'decimal';
    case Enum = 'enum';
    case Float = 'float';
    case Guid = 'guid';
    case Integer = 'integer';
    case Json = 'json';
    case JsonObject = 'json_object';
    case Jsonb = 'jsonb';
    case JsonbObject = 'jsonb_object';
    case Number = 'number';
    case SmallFloat = 'smallfloat';
    case SmallInt = 'smallint';
    case String = 'string';
    case Text = 'text';
    case Time = 'time_immutable';

    public function getBindingType(): ParameterType
    {
        return Type::getType($this->value)->getBindingType();
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return Type::getType($this->value)->getSQLDeclaration($column, $platform);
    }
}
