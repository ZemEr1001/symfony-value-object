<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Exception;

use DomainException;
use Throwable;

final class ValueObjectLogicException extends DomainException
{
    public function __construct(
        string $message,
        private readonly string $description = '',
        private readonly string $fieldName = '',
        private readonly mixed $value = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            code: $code,
            previous: $previous,
        );
    }

    public function getFieldName(): string
    {
        return $this->fieldName;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }
}
