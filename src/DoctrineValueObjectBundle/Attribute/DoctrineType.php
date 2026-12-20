<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute;

use Attribute;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;

/**
 * Атрибут для автоматической регистрации ValueObject как типа Doctrine
 *
 * Пример использования:
 * #[DoctrineType]
 * final readonly class OfferName extends NonEmptyString {}
 *
 * Если не передавать $name то названием типа будет выступать класс текущего объекта
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DoctrineType
{
    public function __construct(
        public ?string $name = null,
        public DbType|string|null $dbType = null,
    ) {
    }
}
