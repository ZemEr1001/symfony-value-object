<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use Symfony\Component\Serializer\Exception\LogicException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListCreateFromArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListToScalarArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListTryCreateFromArray;

final class ListNormalizer implements NormalizerInterface, DenormalizerInterface
{
    public const STRICT = 'list_normalizer_strict';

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
        return ($data instanceof ListToScalarArray) ? $data->toScalarArray() : $data;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return ($data instanceof ListToScalarArray);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [ListToScalarArray::class => true];
    }
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $context = array_merge($this->defaultContext, $context);
        $strict = $context[self::STRICT];
        if (!$strict) {
            if (!is_a(object_or_class: $type, class: ListTryCreateFromArray::class, allow_string: true)) {
                throw new LogicException(sprintf('Can`t denormalize "%s" because type not implemented ListTryCreateFromArray::class', $type));
            }
            return $type::tryFromArray($data);
        }


        if (!is_a(object_or_class: $type, class: ListCreateFromArray::class, allow_string: true)) {
            throw new LogicException(sprintf('Can`t denormalize "%s" because type not implemented ListCreateFromArray::class', $type));
        }
        return $type::fromArray($data);

    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a(object_or_class: $type, class: ListTryCreateFromArray::class, allow_string: true) ||
            is_a(object_or_class: $type, class: ListCreateFromArray::class, allow_string: true)
            ;
    }


}
