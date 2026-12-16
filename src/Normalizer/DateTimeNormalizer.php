<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Normalizer;

use DateTimeImmutable;
use Symfony\Component\Serializer\Exception\InvalidArgumentException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use ZemEr1001\ValueObject\ValueObject\AbstractType\AbstractDateTime;

final class DateTimeNormalizer  implements NormalizerInterface, DenormalizerInterface
{
    public const STRICT = 'date_time_normalizer_strict';
    public const FORMAT_KEY = 'datetime_format';
    public const TIMEZONE_KEY = 'datetime_timezone';
    public const CAST_KEY = 'datetime_cast';
    public const CAST_INT = 'int';
    public const CAST_FLOAT = 'float';
    public const FORCE_TIMEZONE_KEY = 'datetime_force_timezone';

    private array $defaultContext = [
        self::FORMAT_KEY => 'Y-m-d H:i:s',
        self::TIMEZONE_KEY => null,
        self::CAST_KEY => null,
        self::FORCE_TIMEZONE_KEY => false,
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

    public function getSupportedTypes(?string $format): array
    {
        return [
            AbstractDateTime::class => true,
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): int|float|string
    {
        if (!$data instanceof AbstractDateTime) {
            throw new InvalidArgumentException('The object must implement the "AbstractDateTime".');
        }
        $data = $data->toDateTime();

        $dateTimeFormat = $context[self::FORMAT_KEY] ?? $this->defaultContext[self::FORMAT_KEY];
        $timezone = $this->getTimezone($context);

        if (null !== $timezone) {
            $data = clone $data;
            $data = $data->setTimezone($timezone);
        }

        return match ($context[self::CAST_KEY] ?? $this->defaultContext[self::CAST_KEY] ?? false) {
            self::CAST_INT => (int) $data->format($dateTimeFormat),
            self::CAST_FLOAT => (float) $data->format($dateTimeFormat),
            default => $data->format($dateTimeFormat),
        };
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof AbstractDateTime || $data instanceof \DateTimeInterface;
    }

    /**
     * @throws NotNormalizableValueException
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ?AbstractDateTime
    {
        $returnType = $type;
        $context = array_merge($this->defaultContext, $context);
        if (!is_a($returnType, AbstractDateTime::class, true)) {
            throw new NotNormalizableValueException('Must denormalize in AbstractDateTime');
        }
        if (\is_int($data) || \is_float($data)) {
            switch ($context[self::FORMAT_KEY] ?? $this->defaultContext[self::FORMAT_KEY] ?? null) {
                case 'U':
                    $data = \sprintf('%d', $data);
                    break;
                case 'U.u':
                    $data = \sprintf('%.6F', $data);
                    break;
            }
        }

        if (!\is_string($data) || '' === trim($data)) {
            if ($context[self::STRICT]) {
                throw NotNormalizableValueException::createForUnexpectedDataType('The data is either not an string, an empty string, or null; you should pass a string that can be parsed with the passed format or a valid DateTime string.', $data, ['string'], $context['deserialization_path'] ?? null, true);
            }
            return null;
        }

        try {
            $type = DateTimeImmutable::class;

            $timezone = $this->getTimezone($context);
            $dateTimeFormat = $context[self::FORMAT_KEY] ?? null;

            if (null !== $dateTimeFormat) {
                if (false !== $object = $type::createFromFormat($dateTimeFormat, $data, $timezone)) {
                    return $returnType::tryFrom($this->enforceTimezone($object, $context));
                }
                if ($context[self::STRICT]) {
                    $dateTimeErrors = $type::getLastErrors();
                    throw NotNormalizableValueException::createForUnexpectedDataType(\sprintf('Parsing datetime string "%s" using format "%s" resulted in %d errors: ', $data, $dateTimeFormat, $dateTimeErrors['error_count'])."\n".implode("\n", $this->formatDateTimeErrors($dateTimeErrors['errors'])), $data, ['string'], $context['deserialization_path'] ?? null, true);
                }

                return null;
            }

            $defaultDateTimeFormat = $this->defaultContext[self::FORMAT_KEY] ?? null;

            if (null !== $defaultDateTimeFormat) {
                if (false !== $object = $type::createFromFormat($defaultDateTimeFormat, $data, $timezone)) {
                    return $returnType::tryFrom($this->enforceTimezone($object, $context));
                }
            }

            $dateTimeObject = new $type($data, $timezone);

            if (null !== $defaultDateTimeFormat && !\array_key_exists(self::FORMAT_KEY, $context)) {
                trigger_deprecation('symfony/serializer', '8.1', 'Parsing date "%s" for type "%s" using the loose constructor is deprecated and will throw a "%s" in 9.0 when it does not match the default format "%s". Either fix the input to match the format, or pass "%s" => null in the denormalization context to opt in to the loose parser explicitly.', $data, $type, NotNormalizableValueException::class, $defaultDateTimeFormat, self::FORMAT_KEY);
            }

            $date = $this->enforceTimezone($dateTimeObject, $context);

            return $returnType::tryFrom($date);

        } catch (NotNormalizableValueException $e) {
            throw $e;
        } catch (\Exception $e) {
            if ($context[self::STRICT]) {
                throw NotNormalizableValueException::createForUnexpectedDataType($e->getMessage(), $data, ['string'], $context['deserialization_path'] ?? null, false, $e->getCode(), $e);
            }
            return null;
        }
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_a($type, AbstractDateTime::class, true);
    }

    /**
     * Formats datetime errors.
     *
     * @return string[]
     */
    private function formatDateTimeErrors(array $errors): array
    {
        $formattedErrors = [];

        foreach ($errors as $pos => $message) {
            $formattedErrors[] = \sprintf('at position %d: %s', $pos, $message);
        }

        return $formattedErrors;
    }

    private function getTimezone(array $context): ?\DateTimeZone
    {
        $dateTimeZone = $context[self::TIMEZONE_KEY] ?? $this->defaultContext[self::TIMEZONE_KEY];

        if (null === $dateTimeZone) {
            return null;
        }

        return $dateTimeZone instanceof \DateTimeZone ? $dateTimeZone : new \DateTimeZone($dateTimeZone);
    }

    private function enforceTimezone(\DateTime|\DateTimeImmutable $object, array $context): \DateTimeInterface
    {
        $timezone = $this->getTimezone($context);
        $forceTimezone = $context[self::FORCE_TIMEZONE_KEY] ?? $this->defaultContext[self::FORCE_TIMEZONE_KEY];

        if (null === $timezone || !$forceTimezone) {
            return $object;
        }

        return $object->setTimezone($timezone);
    }
}
