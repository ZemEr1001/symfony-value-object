<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\DoctrineValueObjectBundle;

use Doctrine\DBAL\Types\Type;
use Override;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\CompilerPass\RegisterDoctrineTypesPass;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ListValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\TypeResolver\TypeResolver;
use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Normalizer\DateTimeNormalizer;
use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Normalizer\ListNormalizer;
use ZemEr1001\ValueObject\Normalizer\TypedListNormalizer;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToDateTimeImmutable;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateConvertToTimestamp;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromDateTime;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromString;
use ZemEr1001\ValueObject\ValueObject\Contract\Date\DateTryCreateFromTimestamp;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListCreateFromArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListToScalarArray;

/**
 * Bundle для автоматической регистрации типов Doctrine для ValueObject
 */
final class DoctrineValueObjectBundle extends AbstractBundle
{
    public const PARAM_VALUE_OBJECT_TYPES = 'doctrine_value_object.types';

    /**
     * Правила сопоставления интерфейсов ValueObject с классами Doctrine-типов по умолчанию.
     */
    public const DEFAULT_TYPE_RULES = [
        [
            'name' => 'date_time_value_object',
            'create_interfaces' => [
                DateTryCreateFromDateTime::class,
                DateTryCreateFromString::class,
                DateTryCreateFromTimestamp::class,
            ],
            'format_interfaces' => [
                DateConvertToDateTimeImmutable::class,
                DateConvertToString::class,
                DateConvertToTimestamp::class,
            ],
            'doctrine_type' => DateTimeValueObjectType::class,
            'priority' => 20,
        ],
        [
            'name' => 'list_value_object',
            'create_interfaces' => [ListCreateFromArray::class],
            'format_interfaces' => [ListToScalarArray::class],
            'doctrine_type' => ListValueObjectType::class,
            'priority' => 10,
        ],
        [
            'name' => 'value_object',
            'create_interfaces' => [CreateFrom::class],
            'format_interfaces' => [ConvertToScalar::class],
            'doctrine_type' => ValueObjectType::class,
            'priority' => 0,
        ],
    ];

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition
            ->rootNode()
                ->children()
                    ->arrayNode('type_rules')
                        ->prototype('array')
                            ->children()
                                ->scalarNode('name')->isRequired()->end()
                                ->arrayNode('create_interfaces')
                                    ->scalarPrototype()->isRequired()->end()
                                    ->isRequired()
                                ->end()
                                ->arrayNode('format_interfaces')
                                    ->scalarPrototype()->isRequired()->end()
                                    ->isRequired()
                                ->end()
                                ->scalarNode('doctrine_type')->isRequired()->end()
                                ->integerNode('priority')->defaultValue(0)->end()
                            ->end()
                        ->end()
                        ->defaultValue([])
                    ->end()
                ->end()
            ->end();
    }

    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $typeRules = $config['type_rules'] ?: self::DEFAULT_TYPE_RULES;

        $container->setParameter('doctrine_value_object.type_rules', $typeRules);

        // Регистрируем TypeResolver как сервис с фабрикой
        $resolverDef = new Definition(TypeResolver::class);
        $resolverDef->setFactory([TypeResolver::class, 'createFromArrayConfig']);
        $resolverDef->setArguments([$typeRules]);
        $resolverDef->setPublic(true);
        $container->setDefinition('doctrine_value_object.type_resolver', $resolverDef);

        // Регистрируем нормализаторы Serializer
        $services = $configurator->services();

        $services->set(DateTimeNormalizer::class)
            ->tag('serializer.normalizer', ['priority' => 100]);

        $services->set(EnumNormalizer::class)
            ->tag('serializer.normalizer', ['priority' => 100]);

        $services->set(TypedListNormalizer::class)
            ->tag('serializer.normalizer', ['priority' => 100]);

        $services->set(ListNormalizer::class)
            ->tag('serializer.normalizer', ['priority' => 50]);

        $services->set(CommonNormalizer::class)
            ->tag('serializer.normalizer', ['priority' => -100]);
    }

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Клиенты регистрируют ValueObject как сервисы с autoconfigure: true.
        // Атрибут #[DoctrineType] добавляет сервису тег, который обрабатывает RegisterDoctrineTypesPass.
        $container->registerAttributeForAutoconfiguration(
            DoctrineType::class,
            static function (ChildDefinition $definition, DoctrineType $attribute, \ReflectionClass $reflector): void {
                $tagAttributes = ['name' => $attribute->name ?? $reflector->getName()];

                if ($attribute->dbType !== null) {
                    $tagAttributes['db_type'] = $attribute->dbType->value;
                }

                $definition->addTag(RegisterDoctrineTypesPass::TAG, $tagAttributes);
            }
        );

        // Приоритет по умолчанию: pass должен выполняться после AttributeAutoconfigurationPass
        // и ResolveInstanceofConditionalsPass, которые проставляют теги.
        $container->addCompilerPass(new RegisterDoctrineTypesPass(
            typesParameterName: self::PARAM_VALUE_OBJECT_TYPES,
            typeRulesParameterName: 'doctrine_value_object.type_rules',
        ));
    }

    #[Override]
    public function boot(): void
    {
        if (!$this->container->hasParameter(self::PARAM_VALUE_OBJECT_TYPES)) {
            return;
        }

        $types = $this->container->getParameter(self::PARAM_VALUE_OBJECT_TYPES);

        if (!is_array($types)) {
            return;
        }

        $typeRegistry = Type::getTypeRegistry();

        foreach ($types as $typeName => $typeConfig) {
            if (Type::hasType($typeName)) {
                continue;
            }

            $valueObjectClass = $typeConfig['value_object_class'] ?? null;
            $typeClass = $typeConfig['type_class'] ?? null;
            $dbType = $typeConfig['db_type'] ?? null;

            if ($typeClass === null || !class_exists($typeClass)) {
                throw new DoctrineValueObjectBundleException(
                    'Undefined type class for '.$typeName
                );
            }

            if ($valueObjectClass === null) {
                continue;
            }

            $doctrineType = new $typeClass($valueObjectClass, $typeName, $dbType);
            $typeRegistry->register($typeName, $doctrineType);
        }
    }
}
