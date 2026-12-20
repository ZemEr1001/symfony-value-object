<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use Override;

/**
 * Делегирует SQL-декларацию, binding type и SQL-преобразования
 * встроенному Doctrine-типу, чтобы использовать возможности конкретной БД.
 *
 * @internal
 */
trait DelegatesToDoctrineType
{
    abstract protected function getUnderlyingType(): Type;

    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $this->getUnderlyingType()->getSQLDeclaration($column, $platform);
    }

    #[Override]
    public function getBindingType(): ParameterType
    {
        return $this->getUnderlyingType()->getBindingType();
    }

    #[Override]
    public function convertToDatabaseValueSQL(string $sqlExpr, AbstractPlatform $platform): string
    {
        return $this->getUnderlyingType()->convertToDatabaseValueSQL($sqlExpr, $platform);
    }

    #[Override]
    public function convertToPHPValueSQL(string $sqlExpr, AbstractPlatform $platform): string
    {
        return $this->getUnderlyingType()->convertToPHPValueSQL($sqlExpr, $platform);
    }
}
