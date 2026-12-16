<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Normalizer\TypedListNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\TypedNames;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Serializer;

final class TypedListNormalizerTest extends TestCase
{
    private Serializer $serializer;

    protected function setUp(): void
    {
        $typedListNormalizer = new TypedListNormalizer();
        $commonNormalizer = new CommonNormalizer();

        $this->serializer = new Serializer(
            [$typedListNormalizer, $commonNormalizer],
            [new ArrayDenormalizer(), $typedListNormalizer, $commonNormalizer]
        );
    }

    public function testNormalizeTypedList(): void
    {
        $list = new TypedNames(new Name('Alice'), new Name('Bob'));

        $this->assertSame(['Alice', 'Bob'], $this->serializer->normalize($list));
    }

    public function testDenormalizeTypedList(): void
    {
        $list = $this->serializer->denormalize(['Alice', 'Bob'], TypedNames::class);

        $this->assertInstanceOf(TypedNames::class, $list);
        $this->assertCount(2, $list);

        $names = [];
        foreach ($list as $name) {
            $this->assertInstanceOf(Name::class, $name);
            $names[] = $name->toScalar();
        }

        $this->assertSame(['Alice', 'Bob'], $names);
    }
}
