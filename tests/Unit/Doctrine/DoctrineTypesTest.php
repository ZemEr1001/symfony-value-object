<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Doctrine;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Platforms\SQLServerPlatform;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ListValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Count;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Names;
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

    public function testValueObjectTypeUsesPlatformCapabilities(): void
    {
        $platform = new PostgreSQLPlatform();

        $stringType = new ValueObjectType(Name::class, 'name');
        $this->assertSame('VARCHAR(50)', $stringType->getSQLDeclaration(['length' => 50], $platform));
        $this->assertSame(ParameterType::STRING, $stringType->getBindingType());

        $intType = new ValueObjectType(Count::class, 'count');
        $this->assertSame(ParameterType::INTEGER, $intType->getBindingType());

        $jsonType = new ValueObjectType(Name::class, 'name', DbType::Json);
        $this->assertSame('JSON', $jsonType->getSQLDeclaration([], $platform));
        $this->assertSame('"Alice"', $jsonType->convertToDatabaseValue(Name::from('Alice'), $platform));

        $phpValue = $jsonType->convertToPHPValue('"Alice"', $platform);
        $this->assertInstanceOf(Name::class, $phpValue);
        $this->assertSame('Alice', $phpValue->toScalar());
    }

    public function testListValueObjectTypeUsesPlatformJsonType(): void
    {
        $type = new ListValueObjectType(Names::class, Names::class);

        $this->assertSame('JSON', $type->getSQLDeclaration([], new PostgreSQLPlatform()));
        $this->assertSame('JSON', $type->getSQLDeclaration([], new MySQLPlatform()));
        $this->assertSame('CLOB', $type->getSQLDeclaration([], new SQLitePlatform()));

        $jsonbType = new ListValueObjectType(Names::class, Names::class, DbType::Jsonb);
        $this->assertSame('JSONB', $jsonbType->getSQLDeclaration([], new PostgreSQLPlatform()));

        $platform = new PostgreSQLPlatform();
        $names = Names::fromArray(['Alice', 'Bob']);
        $dbValue = $type->convertToDatabaseValue($names, $platform);

        $this->assertSame('["Alice","Bob"]', $dbValue);
        $phpValue = $type->convertToPHPValue($dbValue, $platform);
        $this->assertInstanceOf(Names::class, $phpValue);
        $this->assertSame(['Alice', 'Bob'], $phpValue->toScalarArray());
    }

    public function testDateTimeValueObjectTypeUsesPlatformDeclarationAndFormat(): void
    {
        $type = new DateTimeValueObjectType(CreatedAt::class, 'created_at');

        $this->assertSame('TIMESTAMP(0) WITH TIME ZONE', $type->getSQLDeclaration([], new PostgreSQLPlatform()));
        $this->assertSame('DATETIME', $type->getSQLDeclaration([], new MySQLPlatform()));
        $this->assertSame('DATETIME', $type->getSQLDeclaration([], new SQLitePlatform()));
        $this->assertSame('DATETIMEOFFSET(6)', $type->getSQLDeclaration([], new SQLServerPlatform()));

        $platform = new PostgreSQLPlatform();
        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');
        $dbValue = $type->convertToDatabaseValue($createdAt, $platform);

        $this->assertIsString($dbValue);
        $this->assertMatchesRegularExpression('/^2024-05-01 12:30:00[+-]\d{4}$/', $dbValue);

        $phpValue = $type->convertToPHPValue($dbValue, $platform);
        $this->assertInstanceOf(CreatedAt::class, $phpValue);
        $this->assertSame('2024-05-01 12:30:00', $phpValue->toString());
    }

    public function testDateTimeValueObjectTypeSupportsConfiguredDbType(): void
    {
        $platform = new PostgreSQLPlatform();
        $type = new DateTimeValueObjectType(CreatedAt::class, 'created_at', DbType::Date);

        $this->assertSame('DATE', $type->getSQLDeclaration([], $platform));

        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');
        $this->assertSame('2024-05-01', $type->convertToDatabaseValue($createdAt, $platform));

        $phpValue = $type->convertToPHPValue('2024-05-01', $platform);
        $this->assertInstanceOf(CreatedAt::class, $phpValue);
        $this->assertSame('2024-05-01 00:00:00', $phpValue->toString());
    }
}
