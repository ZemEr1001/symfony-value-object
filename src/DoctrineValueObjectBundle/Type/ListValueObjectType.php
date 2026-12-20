<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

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
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListCreateFromArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListToScalarArray;

/**
 * Универсальный тип Doctrine для списков.
 *
 * По умолчанию использует платформенный JSON-тип (JSON/JSONB/CLOB и т.д.),
 * либо явно заданный тип Doctrine DBAL.
 */
final class ListValueObjectType extends Type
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

        if ($value instanceof $this->valueObjectClass && is_a($value, ListToScalarArray::class, true)) {
            return $this->getUnderlyingType()->convertToDatabaseValue($value->toScalarArray(), $platform);
        }

        throw InvalidType::new(
            $value,
            $this->valueObjectClass,
            ['null', ListToScalarArray::class]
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

            if ($convertedValue === null) {
                return null;
            }

            if (!is_a($this->valueObjectClass, ListCreateFromArray::class, true)) {
                throw new DoctrineValueObjectBundleException('Failed to create '. $this->valueObjectClass. '.  Class MUST implements ListCreateFromArray');
            }

            return $this->valueObjectClass::fromArray($convertedValue);
        } catch (Throwable $e) {
            throw InvalidFormat::new(
                $value,
                $this->valueObjectClass,
                '',
                $e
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
        return $this->underlyingType ??= Type::getType($this->dbType ?? Types::JSON);
    }
}
