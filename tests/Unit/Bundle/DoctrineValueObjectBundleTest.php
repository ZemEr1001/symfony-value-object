<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Bundle;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle;
use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Normalizer\DateTimeNormalizer;
use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Normalizer\ListNormalizer;
use ZemEr1001\ValueObject\Normalizer\TypedListNormalizer;

final class DoctrineValueObjectBundleTest extends TestCase
{
    public function testExtensionRegistersServicesAndDefaults(): void
    {
        $bundle = new DoctrineValueObjectBundle();
        $extension = $bundle->getContainerExtension();

        $this->assertSame('doctrine_value_object', $extension->getAlias());

        $container = new ContainerBuilder();
        $extension->load([], $container);

        $this->assertSame(
            DoctrineValueObjectBundle::DEFAULT_TYPE_RULES,
            $container->getParameter('doctrine_value_object.type_rules')
        );
        $this->assertTrue($container->hasDefinition('doctrine_value_object.type_resolver'));

        foreach ([
            DateTimeNormalizer::class,
            EnumNormalizer::class,
            TypedListNormalizer::class,
            ListNormalizer::class,
            CommonNormalizer::class,
        ] as $normalizer) {
            $this->assertTrue($container->hasDefinition($normalizer), $normalizer . ' must be registered');
        }
    }

    public function testExtensionUsesCustomTypeRules(): void
    {
        $bundle = new DoctrineValueObjectBundle();
        $extension = $bundle->getContainerExtension();

        $rules = [
            [
                'name' => 'custom',
                'create_interfaces' => ['App\\Contract\\CreateFrom'],
                'format_interfaces' => ['App\\Contract\\ConvertToScalar'],
                'doctrine_type' => 'App\\Doctrine\\CustomType',
                'priority' => 5,
            ],
        ];

        $container = new ContainerBuilder();
        $extension->load([['type_rules' => $rules]], $container);

        $this->assertSame($rules, $container->getParameter('doctrine_value_object.type_rules'));
    }
}
