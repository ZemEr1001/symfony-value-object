<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Override;
use Throwable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\AbstractType\UnsignedInteger;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;

/**
 * Универсальный тип Doctrine для ValueObject
 *
 * Поддерживает ValueObject с методами:
 * - toScalar(): string|int|float|bool|null
 * - from(mixed): static
 */
final class ValueObjectType extends Type
{
    private ?DbType $dbType;

    /**
     * @param class-string<ConvertToScalar&CreateFrom> $valueObjectClass
     */
    public function __construct(
        public readonly string $valueObjectClass,
        private readonly string $typeName,
        ?string $dbType = null,
    ) {
        $this->dbType = $dbType !== null ? DbType::from($dbType) : null;
    }

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof $this->valueObjectClass) {
            return $value->toScalar();
        }

        throw InvalidType::new(
            $value,
            $this->valueObjectClass,
            ['null', $this->valueObjectClass]
        );
    }

    #[Override]
    public function convertToPhpValue(mixed $value, AbstractPlatform $platform): ?object
    {
        if ($value === null) {
            return null;
        }

        try {
            return $this->valueObjectClass::from($value);
        } catch (ValueObjectCreateException|Throwable $e) {
            throw InvalidFormat::new(
                value: $value,
                toType: $this->valueObjectClass,
                expectedFormat: '',
                previous: $e
            );
        }
    }

    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        if ($this->dbType instanceof DbType) {
            return $this->dbType->getSQLDeclaration($column,  $platform);
        }

        $scalarType = $this->getScalarType();

        return match ($scalarType) {
            'string' => $platform->getStringTypeDeclarationSQL($column),
            'int' => $platform->getIntegerTypeDeclarationSQL($column),
            'float' => $platform->getFloatDeclarationSQL($column),
            'bool' => $platform->getBooleanTypeDeclarationSQL($column),
            default => $platform->getStringTypeDeclarationSQL($column),
        };
    }

    #[Override]
    public function getBindingType(): ParameterType
    {
        if ($this->dbType instanceof DbType) {
            return $this->dbType->getBindingType();
        }

        $scalarType = $this->getScalarType();

        return match ($scalarType) {
            'string' => ParameterType::STRING,
            'int' => ParameterType::INTEGER,
            'float' => ParameterType::STRING,
            'bool' => ParameterType::BOOLEAN,
            default => ParameterType::STRING,
        };
    }

    #[Override]
    public function getMappedDatabaseTypes(AbstractPlatform $platform): array
    {
        return [$this->typeName => $this->typeName];
    }

    private function getScalarType(): string
    {
        $reflectionClass = new \ReflectionClass($this->valueObjectClass);
        $returnType = $reflectionClass->getMethod('toScalar')->getReturnType();

        if ($returnType instanceof \ReflectionNamedType) {
            return $returnType->getName();
        }

        return is_a($this->valueObjectClass, UnsignedInteger::class, true) ? 'int' : 'string';
    }
}
