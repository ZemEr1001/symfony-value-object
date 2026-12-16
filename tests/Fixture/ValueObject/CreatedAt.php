<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Fixture\ValueObject;

use ZemEr1001\ValueObject\AbstractTypes\AbstractDateTime;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;

#[DoctrineType]
final readonly class CreatedAt extends AbstractDateTime
{
}
