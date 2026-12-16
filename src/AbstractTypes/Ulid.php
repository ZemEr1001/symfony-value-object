<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\AbstractTypes;

use DateTimeImmutable;
use JsonSerializable;
use ZemEr1001\ValueObject\ConvertToScalar;
use ZemEr1001\ValueObject\CreateFrom;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\TryCreateFrom;
use ReflectionClass;
use Stringable;

abstract readonly class Ulid implements Stringable, ConvertToScalar, CreateFrom, TryCreateFrom, JsonSerializable
{
    protected const ULID_PATTERN = '/^[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}$/i';
    protected const CROCKFORD_ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    protected string $value;
    protected DateTimeImmutable $createdAt;

    protected function __construct(string $value)
    {
        $this->value = $value;
        $this->createdAt = DateTimeImmutable::createFromTimestamp(static::getTimestamp($value));
    }

    public function toScalar(): string
    {
        return $this->value;
    }

    public static function validate(mixed $value): bool
    {
        if (is_scalar($value) || $value instanceof Stringable) {
            $id = trim((string) $value);
            if ( preg_match(self::ULID_PATTERN, $id) === 1) {
                $timestamp = static::getTimestamp($id);
                $dt = DateTimeImmutable::createFromTimestamp($timestamp);
                if ($dt > new DateTimeImmutable('2000-01-01 00:00:00')) {
                    return true;
                }

            }
        }

        return false;
    }


    protected static function getTimestamp(string $ulid): ?float
    {
        $timePart = strtoupper(substr($ulid, 0, 10));
        $base = 32;
        $timestampMs = 0;

        for ($i = 0; $i < 10; $i++) {
            $char = $timePart[$i];
            $value = strpos(self::CROCKFORD_ALPHABET, $char);

            if ($value === false) {
                return null;
            }

            $timestampMs = ($timestampMs * $base) + $value;
        }

        return $timestampMs / 1000;
    }

    /**
     * @throws ValueObjectCreateException - если переданое значение не является mongo object id
     */
    public static function from(mixed $value): static
    {
        if (self::validate($value)) {
            return new static(trim((string) $value));
        }

        throw new ValueObjectCreateException(
            message: '"' . static::getName() . '" MUST BE valid ULID string.',
            description: '"' . static::getDomainName() . '" должно быть валидной строкой ULID.',
            fieldName: static::getDomainName(),
            value: $value,
        );
    }

    public static function tryFrom(mixed $value): ?static
    {
        try {
            return static::from($value);
        } catch (ValueObjectCreateException) {
            return null;
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
    public function jsonSerialize(): mixed
    {
        return (string) $this;
    }

    protected static function getName(): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', new ReflectionClass(static::class)->getShortName()));
    }

    public static function getDomainName(): string
    {
        return static::getName();
    }
}
