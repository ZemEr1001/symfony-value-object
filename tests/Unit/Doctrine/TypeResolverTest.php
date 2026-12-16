<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Doctrine;

use ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Exception\DoctrineValueObjectBundleException;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\DateTimeValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ListValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\TypeResolver\TypeResolver;
use ZemEr1001\ValueObject\Tests\Fixture\InvalidValueObject;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Count;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Names;
use PHPUnit\Framework\TestCase;

final class TypeResolverTest extends TestCase
{
    private TypeResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = TypeResolver::createFromArrayConfig(DoctrineValueObjectBundle::DEFAULT_TYPE_RULES);
    }

    public function testResolveScalarValueObject(): void
    {
        $this->assertSame(ValueObjectType::class, $this->resolver->resolve(new \ReflectionClass(Name::class)));
        $this->assertSame(ValueObjectType::class, $this->resolver->resolve(new \ReflectionClass(Count::class)));
    }

    public function testResolveListValueObject(): void
    {
        $this->assertSame(ListValueObjectType::class, $this->resolver->resolve(new \ReflectionClass(Names::class)));
    }

    public function testResolveDateTimeValueObject(): void
    {
        $this->assertSame(DateTimeValueObjectType::class, $this->resolver->resolve(new \ReflectionClass(CreatedAt::class)));
    }

    public function testResolveThrowsForValueObjectWithoutRequiredInterfaces(): void
    {
        $this->expectException(DoctrineValueObjectBundleException::class);

        $this->resolver->resolve(new \ReflectionClass(InvalidValueObject::class));
    }
}
