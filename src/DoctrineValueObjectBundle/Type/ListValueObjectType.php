<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidFormat;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonbType;
use Override;
use Throwable;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListCreateFromArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListToScalarArray;

/**
 * Универсальный тип Doctrine для списков
 */
final class ListValueObjectType extends JsonbType
{
    /**
     * @param class-string<ConvertToScalar&CreateFrom> $valueObjectClass
     */
    public function __construct(
        public readonly string $valueObjectClass,
        private readonly string $typeName,
        ?string $dbType = null,
    ) {
    }

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof $this->valueObjectClass && is_a($value, ListToScalarArray::class, true)) {
            return parent::convertToDatabaseValue($value->toScalarArray(), $platform);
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
        $value = parent::convertToPhpValue($value, $platform);

        if ($value === null) {
            return null;
        }

        try {
            if (!is_a($this->valueObjectClass, ListCreateFromArray::class, true)) {
                throw new DoctrineValueObjectBundleException('Failed to create '. $this->valueObjectClass. '.  Class MUST implements ListCreateFromArray');
            }
            return $this->valueObjectClass::fromArray($value);
        } catch (ValueObjectCreateException|Throwable $e) {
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
        return [$this->typeName => $this->typeName];
    }
}
