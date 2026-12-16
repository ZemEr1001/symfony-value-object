<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;

enum DbType: string
{
    case Integer = 'integer';
    case Bigint = 'bigint';
    case Float = 'float';
    case String = 'string';
    case Boolean = 'boolean';



     public function getBindingType(): ParameterType
    {
        return match ($this) {
            self::String => ParameterType::STRING,
            self::Bigint, self::Integer => ParameterType::INTEGER,
            self::Float => ParameterType::STRING,
            self::Boolean => ParameterType::BOOLEAN,
        };
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return match ($this) {
            self::String => $platform->getStringTypeDeclarationSQL($column),
            self::Bigint => $platform->getBigIntTypeDeclarationSQL($column),
            self::Integer => $platform->getIntegerTypeDeclarationSQL($column),
            self::Float => $platform->getFloatDeclarationSQL($column),
            self::Boolean => $platform->getBooleanTypeDeclarationSQL($column),
        };
    }
}
