<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Bundle;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\CompilerPass\RegisterDoctrineTypesPass;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ListValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Count;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Names;

final class RegisterDoctrineTypesPassTest extends TestCase
{
    public function testCollectsTaggedValueObjectServices(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('doctrine_value_object.type_rules', DoctrineValueObjectBundle::DEFAULT_TYPE_RULES);

        $container->register(Name::class, Name::class)
            ->addTag(RegisterDoctrineTypesPass::TAG, ['name' => 'custom_name', 'db_type' => DbType::String->value]);
        $container->register(Count::class, Count::class)
            ->addTag(RegisterDoctrineTypesPass::TAG, ['name' => Count::class]);
        $container->register(Names::class, Names::class)
            ->addTag(RegisterDoctrineTypesPass::TAG, ['name' => Names::class]);
        $container->register(CreatedAt::class, CreatedAt::class)
            ->addTag(RegisterDoctrineTypesPass::TAG, ['name' => CreatedAt::class]);

        (new RegisterDoctrineTypesPass())->process($container);

        $types = $container->getParameter(DoctrineValueObjectBundle::PARAM_VALUE_OBJECT_TYPES);

        $this->assertIsArray($types);
        $this->assertArrayHasKey('custom_name', $types);
        $this->assertSame(Name::class, $types['custom_name']['value_object_class']);
        $this->assertSame(ValueObjectType::class, $types['custom_name']['type_class']);
        $this->assertSame(DbType::String->value, $types['custom_name']['db_type']);

        $this->assertSame(ValueObjectType::class, $types[Count::class]['type_class']);
        $this->assertSame(ListValueObjectType::class, $types[Names::class]['type_class']);
        $this->assertSame(DateTimeValueObjectType::class, $types[CreatedAt::class]['type_class']);
    }

    public function testDoctrineTypeAttributeAutoconfiguration(): void
    {
        $bundle = new DoctrineValueObjectBundle();

        $container = new ContainerBuilder();
        $bundle->getContainerExtension()->load([], $container);
        $bundle->build($container);

        foreach ([Name::class, Count::class, Names::class, CreatedAt::class] as $class) {
            $container->register($class, $class)->setAutoconfigured(true);
        }

        $container->compile();

        $types = $container->getParameter(DoctrineValueObjectBundle::PARAM_VALUE_OBJECT_TYPES);

        $this->assertIsArray($types);
        $this->assertArrayHasKey(Name::class, $types);
        $this->assertSame(ValueObjectType::class, $types[Name::class]['type_class']);
        $this->assertSame(ListValueObjectType::class, $types[Names::class]['type_class']);
        $this->assertSame(DateTimeValueObjectType::class, $types[CreatedAt::class]['type_class']);
    }
}
