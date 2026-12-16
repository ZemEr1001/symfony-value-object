<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\TypeResolver;

use ZemEr1001\ValueObject\CreateFrom;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;

/**
 * @property class-string[] $createInterfaces список интерфейсов которые должен имплементить (хотя бы один) класс для создания value object
 * @property class-string[] $formatInterfaces список интерфейсов которые должен имплементить (хотя бы один) класс для создания value object
 * @property class-string $doctrineType базовый тип доктрины который будет использоваться
 * @property int $priority приоритет проверки
 */
final readonly class TypeRule
{
    public function __construct(
        public array  $createInterfaces,
        public array  $formatInterfaces,
        public string $doctrineType,
        public int $priority = 0,
    ) {}

    public function resolve(\ReflectionClass $class): ?string
    {
        $create = false;
        $format = false;

        foreach ($this->createInterfaces as $interface) {
            $create |= $class->implementsInterface($interface);
        }

        foreach ($this->formatInterfaces as $interface) {
            $format |= $class->implementsInterface($interface);
        }

        if ($create && $format) {
            return $this->doctrineType;
        }

        if ($create || $format) {
            // Если класс имплементит только один из переданых интерфесов
            throw new DoctrineValueObjectBundleException('ValueObject ' . $class->name . ' must implement one of: '.implode(',' ,$this->createInterfaces).' and '.implode(',' ,$this->formatInterfaces).' interface');
        }

        return null;
    }
}
