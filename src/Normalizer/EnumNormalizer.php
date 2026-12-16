<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use BackedEnum;
use Symfony\Component\Serializer\Exception\LogicException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumCreateFromMixed;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumTryCreateFromMixed;

class EnumNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public const STRICT = 'enum_normalizer_strict';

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
        return $data->value;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof BackedEnum;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            EnumTryCreateFromMixed::class => true,
            EnumCreateFromMixed::class => true,
            BackedEnum::class => true,
        ];
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $context = array_merge($this->defaultContext, $context);
        $strict = $context[self::STRICT];
        if (!$strict) {
            if (!is_a(object_or_class: $type, class: EnumTryCreateFromMixed::class, allow_string: true)) {
                throw new LogicException(sprintf('Can`t denormalize "%s" because type not implemented EnumTryCreateFromMixed::class', $type));
            }
            return $type::tryFromMixed($data);
        }

        if (is_a(object_or_class: $type, class: EnumCreateFromMixed::class, allow_string: true)) {
            return $type::fromMixed($data);
        }

        if (is_a(object_or_class: $type, class: BackedEnum::class, allow_string: true)) {
            return $type::tryFrom($data);
        }

        return null;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a(object_or_class: $type, class: BackedEnum::class, allow_string: true) ||
            is_a(object_or_class: $type, class: EnumTryCreateFromMixed::class, allow_string: true) ||
            is_a(object_or_class: $type, class: EnumCreateFromMixed::class, allow_string: true);
    }
}
