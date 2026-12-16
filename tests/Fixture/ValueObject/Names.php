<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Fixture\ValueObject;

use ZemEr1001\ValueObject\AbstractTypes\AbstractList;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;

#[DoctrineType]
final class Names extends AbstractList
{
    protected function getItemClass(): string
    {
        return Name::class;
    }
}
