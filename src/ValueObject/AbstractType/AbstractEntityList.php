<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\ValueObject\AbstractType;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;
use ZemEr1001\ValueObject\ValueObject\Contract\List\ListIsEmpty;

/**
 * @template T of object
 * @implements IteratorAggregate<T>
 */
abstract class AbstractEntityList implements IteratorAggregate, Countable, ListIsEmpty
{
    protected array $items = [];
    protected int $lastIndex = -1;

    /**
     * @param T ...$items
     */
    public function __construct(object ...$items)
    {
        foreach($items as $item) {
            $this->append($item);
        }
    }

    /**
     * @param T $item
     */
    public function append(object $item): void
    {
        $this->items[++$this->lastIndex] = $item;
        $this->onAppend($item);
    }


    /**
     * @param T $item
     */
    protected function onAppend(object $item): void
    {

    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
