<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use Stringable;
use Symfony\Component\Serializer\Exception\LogicException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\TryCreateFrom;

final class CommonNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public const STRICT = 'common_normalizer_strict';

    private array $defaultContext = [
        self::STRICT => true,
    ];

    public function __construct(array $defaultContext = [])
    {
        $this->setDefaultContext($defaultContext);
    }

    public function setDefaultContext(array $defaultContext): void
    {
        $this->defaultContext = array_merge($this->defaultContext, $defaultContext);
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        if ($data instanceof ConvertToScalar) {
            return $data->toScalar();
        }

        if ($data instanceof Stringable) {
            return (string)$data;
        }

        return $data;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return is_a(object_or_class: $data, class: ConvertToScalar::class) ||
            is_a(object_or_class: $data, class: Stringable::class) ;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            ConvertToScalar::class => true,
            Stringable::class => true,
        ];
    }
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $context = array_merge($this->defaultContext, $context);
        $strict = $context[self::STRICT];
        if (!$strict) {
            if (!is_a(object_or_class: $type, class: TryCreateFrom::class, allow_string: true)) {
                throw new LogicException(sprintf('Can`t denormalize "%s" because type not implemented TryCreateFrom::class', $type));
            }
            return $type::tryFrom($data);
        }

        if ($strict) {
            if (!is_a(object_or_class: $type, class: CreateFrom::class, allow_string: true)) {
                throw new LogicException(sprintf('Can`t denormalize "%s" because type not implemented CreateFrom::class', $type));
            }
            return $type::from($data);
        }


        return null;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a(object_or_class: $type, class: TryCreateFrom::class, allow_string: true) ||
            is_a(object_or_class: $type, class: CreateFrom::class, allow_string: true)
            ;
    }


}
