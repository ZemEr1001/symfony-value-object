<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject;

use ZemEr1001\ValueObject\Exception\ValueObjectLogicException;

/**
 * @template T
 */
final readonly class Optional implements ConvertToScalar
{
    /**
     * @var T
     */
    public private(set) mixed $value;

    private bool $nullable;

    private function __construct(mixed $value = null, bool $nullable = false)
    {
        $this->nullable = $nullable;
        $this->value = $value;
    }

    public function isNull(): bool
    {
        return $this->nullable;
    }

    public static function nullable()
    {
        return new self(null, true);
    }

    /**
     * @template U
     * @param U $value
     * @return self<U>
     */
    public static function of(mixed $value): self
    {
        return new self($value, false);
    }

    public function toScalar(): int|bool|float|string|array|null
    {
        if ($this->nullable) {
            return null;
        }

        if ($this->value instanceof ConvertToScalar) {
            return $this->value->toScalar();
        }

        if (is_array($this->value)) {
            return $this->value;
        }

        if (is_scalar($this->value)) {
            return $this->value;
        }

        throw new ValueObjectLogicException('Cannot convert Optional to scalar');
    }
}
