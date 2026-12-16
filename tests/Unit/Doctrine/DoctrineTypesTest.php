<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Doctrine;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use PHPUnit\Framework\TestCase;

final class DoctrineTypesTest extends TestCase
{
    public function testValueObjectTypeConvertsScalar(): void
    {
        $platform = $this->createMock(AbstractPlatform::class);
        $type = new ValueObjectType(Name::class, 'name');

        $this->assertSame('Alice', $type->convertToDatabaseValue(Name::from('Alice'), $platform));

        $phpValue = $type->convertToPHPValue('Alice', $platform);
        $this->assertInstanceOf(Name::class, $phpValue);
        $this->assertSame('Alice', $phpValue->toScalar());

        $this->assertNull($type->convertToDatabaseValue(null, $platform));
        $this->assertNull($type->convertToPHPValue(null, $platform));
        $this->assertSame(ParameterType::STRING, $type->getBindingType());
    }

    public function testDateTimeValueObjectTypeConvertsValue(): void
    {
        $platform = $this->createMock(AbstractPlatform::class);
        $type = new DateTimeValueObjectType(CreatedAt::class, 'created_at');

        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');
        $dbValue = $type->convertToDatabaseValue($createdAt, $platform);

        $this->assertIsString($dbValue);
        $this->assertStringStartsWith('2024-05-01 12:30:00', $dbValue);

        $phpValue = $type->convertToPHPValue($dbValue, $platform);
        $this->assertInstanceOf(CreatedAt::class, $phpValue);
        $this->assertSame('2024-05-01 12:30:00', $phpValue->toString());
    }
}
