<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use ZemEr1001\ValueObject\ValueObject\Contract\List\TypedListInterface;

final class TypedListNormalizer implements NormalizerInterface, DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (!is_array($data)) {
            throw NotNormalizableValueException::createForUnexpectedDataType(
                'Ожидался массив элементов для коллекции.',
                $data,
                ['array'],
                $context['deserialization_path'] ?? null,
                true
            );
        }

        /** @var TypedListInterface|string $type */
        $elementClass = $type::getElementClass();

        $items = $this->denormalizer->denormalize(
            $data,
            $elementClass . '[]',
            $format,
            $context
        );

        return new $type(...$items);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a($type, TypedListInterface::class, true);
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        $array = [];
        foreach ($data as $item) {
            $array[] = $this->denormalizer->normalize($item, $format, $context);
        }
        return $array;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof TypedListInterface;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            TypedListInterface::class => true,
        ];
    }
}
