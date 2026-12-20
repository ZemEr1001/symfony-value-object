<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Override;
use ReflectionClass;
use ReflectionNamedType;
use Throwable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\UnsignedInteger;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;

/**
 * Универсальный тип Doctrine для ValueObject
 *
 * Поддерживает ValueObject с методами:
 * - toScalar(): string|int|float|bool|array|null
 * - from(mixed): static
 *
 * SQL-декларация, binding type и преобразования делегируются
 * выбранному типу Doctrine DBAL, поэтому тип работает с любой БД.
 */
final class ValueObjectType extends Type
{
    use DelegatesToDoctrineType;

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

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof $this->valueObjectClass) {
            return $this->getUnderlyingType()->convertToDatabaseValue($value->toScalar(), $platform);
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
            $convertedValue = $this->getUnderlyingType()->convertToPHPValue($value, $platform);

            return $this->valueObjectClass::from($convertedValue);
        } catch (Throwable $e) {
            throw InvalidFormat::new(
                value: $value,
                toType: $this->valueObjectClass,
                expectedFormat: '',
                previous: $e
            );
        }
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
        if ($this->dbType !== null) {
            return $this->dbType;
        }

        return match ($this->getScalarType()) {
            'int' => Types::INTEGER,
            'float' => Types::FLOAT,
            'bool' => Types::BOOLEAN,
            'array' => Types::JSON,
            'string' => Types::STRING,
            default => is_a($this->valueObjectClass, UnsignedInteger::class, true)
                ? Types::INTEGER
                : Types::STRING,
        };
    }

    private function getScalarType(): ?string
    {
        $reflectionClass = new ReflectionClass($this->valueObjectClass);
        $returnType = $reflectionClass->getMethod('toScalar')->getReturnType();

        if ($returnType instanceof ReflectionNamedType) {
            return $returnType->getName();
        }

        return null;
    }
}
