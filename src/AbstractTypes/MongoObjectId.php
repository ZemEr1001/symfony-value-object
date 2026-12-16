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

abstract readonly class MongoObjectId implements Stringable, ConvertToScalar, CreateFrom, TryCreateFrom, JsonSerializable
{
    protected const MONGO_OBJECT_ID_PATTERN = '/^[0-9a-f]{24}$/i';
    protected string $value;
    protected DateTimeImmutable $createdAt;

    protected function __construct(string $value)
    {
        $this->value = $value;
        $timestamp = hexdec(substr($value, 0, 8));
        $this->createdAt = DateTimeImmutable::createFromTimestamp($timestamp);
    }

    public function toScalar(): string
    {
        return $this->value;
    }

    public static function validate(mixed $value): bool
    {
        if (is_scalar($value) || $value instanceof Stringable) {
            $id = trim((string) $value);
            if ( preg_match(self::MONGO_OBJECT_ID_PATTERN, $id) === 1) {
                $timestamp = hexdec(substr($id, 0, 8));
                $random_value = substr($id, 8, 10);
                $process_id = hexdec(substr($id, 18, 4));
                $counter = hexdec(substr($id, 22, 2));

                if (is_int($counter) && is_int($process_id)) {
                    $dt = DateTimeImmutable::createFromTimestamp($timestamp);
                    if ($dt > new DateTimeImmutable('2000-01-01 00:00:00')) {
                        return true;
                    }
                }
            }
        }

        return false;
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
            message: '"' . static::getName() . '" MUST BE valid MongoDB ObjectId string.',
            description: '"' . static::getDomainName() . '" должно быть валидной строкой MongoDB ObjectId.',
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
