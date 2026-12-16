<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use Override;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Bundle для автоматической регистрации нормализаторов Symfony Serializer
 */
final class NormalizerBundle extends AbstractBundle
{
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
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
}
