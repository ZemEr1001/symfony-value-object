<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject;

final class Validator
{
    private $validator;

    public function __construct(
        public string $message,
        public string $description,
        callable $validator,
    ) {
        $this->validator = $validator;
    }

    public function __invoke(mixed $value): bool
    {
        return ($this->validator)($value);
    }
}
