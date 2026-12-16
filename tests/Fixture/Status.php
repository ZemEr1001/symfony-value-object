<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Fixture;

enum Status: string
{
    case Active = 'active';
    case Disabled = 'disabled';
}
