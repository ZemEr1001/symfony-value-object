<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle\CompilerPass;

use Override;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\TypeResolver\TypeResolver;

/**
 * Compiler pass, который собирает ValueObject-сервисы с атрибутом #[DoctrineType]
 * (проставленные через registerAttributeForAutoconfiguration) и формирует
 * параметр контейнера с описанием Doctrine-типов для регистрации в boot().
 */
final class RegisterDoctrineTypesPass implements CompilerPassInterface
{
    public const string TAG = 'doctrine_value_object.type';

    public function __construct(
        private readonly string $typesParameterName = 'doctrine_value_object.types',
        private readonly string $typeRulesParameterName = 'doctrine_value_object.type_rules',
    ) {
    }

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        $rules = $container->getParameter($this->typeRulesParameterName);
        $resolver = TypeResolver::createFromArrayConfig(is_array($rules) ? $rules : []);

        $types = [];

        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $definition = $container->getDefinition($id);
            $class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);

            if (!is_string($class) || !class_exists($class)) {
                continue;
            }

            $reflectionClass = new \ReflectionClass($class);

            if ($reflectionClass->isAbstract() || $reflectionClass->isInterface()) {
                continue;
            }

            $typeClass = $resolver->resolve($reflectionClass);

            foreach ($tags as $tag) {
                $typeName = $tag['name'] ?? $class;

                $types[$typeName] = [
                    'value_object_class' => $class,
                    'type_class' => $typeClass,
                    'db_type' => $tag['db_type'] ?? null,
                ];
            }
        }

        $container->setParameter($this->typesParameterName, $types);
    }
}
