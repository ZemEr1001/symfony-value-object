<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use ZemEr1001\ValueObject\Normalizer\ListNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Names;
use PHPUnit\Framework\TestCase;

final class ListNormalizerTest extends TestCase
{
    public function testNormalizeAndDenormalize(): void
    {
        $normalizer = new ListNormalizer();
        $names = Names::fromArray(['Alice', 'Bob']);

        $this->assertTrue($normalizer->supportsNormalization($names));
        $this->assertSame(['Alice', 'Bob'], $normalizer->normalize($names));

        $this->assertTrue($normalizer->supportsDenormalization(['Alice'], Names::class));
        $restored = $normalizer->denormalize(['Alice', 'Bob'], Names::class);

        $this->assertInstanceOf(Names::class, $restored);
        $this->assertSame(['Alice', 'Bob'], $restored->toScalarArray());
    }
}
