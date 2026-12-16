<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use;
use ArrayIterator;
use BackedEnum;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Exception\ValueObjectLogicException;
use ZemEr1001\ValueObject\ValueObject\Contract\ConvertToScalar;
use ZemEr1001\ValueObject\ValueObject\Contract\CreateFrom;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumCreateFromMixed;
use ZemEr1001\ValueObject\ValueObject\Contract\Enum\EnumTryCreateFromMixed;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListCreateFromArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListIsEmpty;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListToScalarArray;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListTryCreateFromArray;

/**
 * @template T
 */
abstract class AbstractList implements ListCreateFromArray, ListToScalarArray, ListTryCreateFromArray, IteratorAggregate, Countable, ListIsEmpty, JsonSerializable
{
    protected int $lastIndex = -1;

    /**
     * @var T[]
     */
    protected array $items = [];

    /**
     * @param T[] $items
     */
    public function __construct(array $items = [])
    {
        foreach ($items as $item) {
            $this->append($item);
        }
    }

    /**
     * @param T $item
     * @return void
     */
    public function append(mixed $item): void
    {
        $this->lastIndex += 1;
        $this->items[$this->lastIndex] = $item;
        $this->index($this->lastIndex, $item);
    }

    /**
     * @param T $item
     * @return void
     */
    protected function index(int $index, $item): void
    {

    }

    /**
     * @return class-string
     */
    abstract protected function getItemClass(): string;

    protected function getName(): string
    {
        return substr($this->getItemClass(), strrpos($this->getItemClass(), '\\') + 1);
    }

    protected  function getDomainName(): string
    {
        return $this->getItemClass();
    }

    public static function fromArray(mixed $values): static
    {
        $result = new static();
        $class = $result->getItemClass();
        if (!is_iterable($values)) {
            throw new ValueObjectCreateException(
                message: sprintf('"%s" values MUST BE iterable', $result->getName()),
                description: sprintf('Значение "%s" должно быть итерируемым.', $result->getDomainName()),
                fieldName: $result->getDomainName(),
                value: $values,
            );
        }
        foreach ($values as $value) {
            if ($value instanceof $class) {
                $result->append($value);
            } elseif (is_a($class, CreateFrom::class, true)) {
                $result->append($class::from($value));
            } elseif (is_a($class, EnumCreateFromMixed::class, true)) {
                $result->append($class::fromMixed($value));
            }
        }

        return $result;
    }

    public function toScalarArray(): array
    {
        $result = [];
        foreach ($this->items as $item) {
            if ($item instanceof BackedEnum) {
                $result[] = $item->value;
                continue;
            }
            if (!$item instanceof ConvertToScalar) {
                throw new ValueObjectLogicException(
                    message: sprintf('"%s" items MUST implements ConvertToScalar', $this->getName()),
                    description: sprintf('Элементы списка "%s" должны приводиться к скалярному типу', $this->getDomainName()),
                    fieldName: $this->getDomainName(),
                );
            }
            $result[] = $item->toScalar();
        }

        return $result;
    }

    public function jsonSerialize(): array
    {
        return $this->toScalarArray();
    }

    public static function tryFromArray(mixed $values): ?static
    {
        if (!is_iterable($values)) {
            return null;
        }

        $result = new static();
        $class = $result->getItemClass();

        foreach ($values as $value) {
            if ($value instanceof $class) {
                $result->append($value);
            } elseif (is_a($class, CreateFrom::class, true)) {
                if (($item = $class::tryFrom($value)) instanceof $class) {
                    $result->append($item);
                }
            } elseif (is_a($class, EnumTryCreateFromMixed::class, true)) {
                if (($item = $class::tryFromMixed($value)) instanceof $class) {
                    $result->append($item);
                }
            }
        }

        return array_filter($result->items) === []
            ? null
            : $result;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * @return Traversable<T>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
