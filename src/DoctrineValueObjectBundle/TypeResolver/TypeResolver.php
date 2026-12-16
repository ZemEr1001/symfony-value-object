<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\TypeResolver;

use ZemEr1001\ValueObject\ConvertToScalar;
use ZemEr1001\ValueObject\CreateFrom;
use ZemEr1001\ValueObject\DateConvertToDateTimeImmutable;
use ZemEr1001\ValueObject\DateConvertToString;
use ZemEr1001\ValueObject\DateConvertToTimestamp;
use ZemEr1001\ValueObject\DateTryCreateFromDateTime;
use ZemEr1001\ValueObject\DateTryCreateFromString;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ListValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\ListCreateFromArray;
use ZemEr1001\ValueObject\ListToScalarArray;

/**
 * Определяет тип ValueObject на основе реализованных интерфейсов.
 */
final readonly class TypeResolver
{
    public array $typeRules;

    public function __construct(
        array $typeRules,
    ) {
        $rules = $typeRules;
        usort($rules, function (TypeRule $a, TypeRule $b) {
            return -($a->priority <=> $b->priority);
        });

        $this->typeRules = $rules;
    }

    /**
     * Factory method для создания из конфигурации (используется для DI)
     */
    public static function createFromArrayConfig(array $rulesConfig): self
    {
        $typeRules = array_map(static fn(array $ruleConfig) => new TypeRule(
            createInterfaces: $ruleConfig['create_interfaces'],
            formatInterfaces: $ruleConfig['format_interfaces'],
            doctrineType: $ruleConfig['doctrine_type'],
            priority: $ruleConfig['priority'] ?? 0
        ), $rulesConfig);

        return new self($typeRules);
    }

    /**
     * Определяет класс типа (Type Class) для переданного ValueObject.
     *
     * @throws DoctrineValueObjectBundleException Если ValueObject не реализует необходимые интерфейсы.
     */
    public function resolve(\ReflectionClass $class): string
    {
        foreach ($this->typeRules as $typeRule) {
            if ($result = $typeRule->resolve($class)) {
                return $result;
            }
        }

        throw new DoctrineValueObjectBundleException(
            sprintf(
                'ValueObject %s has DoctrineType attribute but does not implement required interfaces.',
                $class->getName()
            )
        );
    }
}
