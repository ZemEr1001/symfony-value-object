<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Normalizer\DateTimeNormalizer;
use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Normalizer\ListNormalizer;
use ZemEr1001\ValueObject\Normalizer\NormalizerBundle;
use ZemEr1001\ValueObject\Normalizer\TypedListNormalizer;

final class NormalizerBundleTest extends TestCase
{
    public function testExtensionRegistersNormalizers(): void
    {
        $bundle = new NormalizerBundle();
        $extension = $bundle->getContainerExtension();

        $this->assertSame('normalizer', $extension->getAlias());

        $container = new ContainerBuilder();
        $extension->load([], $container);

        $expected = [
            DateTimeNormalizer::class => 100,
            EnumNormalizer::class => 100,
            TypedListNormalizer::class => 100,
            ListNormalizer::class => 50,
            CommonNormalizer::class => -100,
        ];

        foreach ($expected as $normalizer => $priority) {
            $this->assertTrue($container->hasDefinition($normalizer), $normalizer . ' must be registered');

            $tags = $container->getDefinition($normalizer)->getTag('serializer.normalizer');

            $this->assertSame([['priority' => $priority]], $tags);
        }
    }
}
