<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\Name;
use PHPUnit\Framework\TestCase;

final class CommonNormalizerTest extends TestCase
{
    public function testNormalizeConvertToScalar(): void
    {
        $normalizer = new CommonNormalizer();

        $this->assertTrue($normalizer->supportsNormalization(Name::from('Alice')));
        $this->assertSame('Alice', $normalizer->normalize(Name::from('Alice')));
    }

    public function testDenormalizeStrict(): void
    {
        $normalizer = new CommonNormalizer();

        $this->assertTrue($normalizer->supportsDenormalization('Alice', Name::class));
        $value = $normalizer->denormalize('Alice', Name::class);

        $this->assertInstanceOf(Name::class, $value);
        $this->assertSame('Alice', $value->toScalar());
    }

    public function testDenormalizeNonStrictReturnsNullForInvalidValue(): void
    {
        $normalizer = new CommonNormalizer([CommonNormalizer::STRICT => false]);

        $this->assertNull($normalizer->denormalize('', Name::class));
    }
}
