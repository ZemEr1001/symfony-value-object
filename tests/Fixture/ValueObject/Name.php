<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Fixture\ValueObject;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;

#[DoctrineType]
final readonly class Name extends NonEmptyString
{
}
