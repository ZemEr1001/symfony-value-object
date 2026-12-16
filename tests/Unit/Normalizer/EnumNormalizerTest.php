<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\Status;
use PHPUnit\Framework\TestCase;

final class EnumNormalizerTest extends TestCase
{
    public function testNormalizeAndDenormalizeBackedEnum(): void
    {
        $normalizer = new EnumNormalizer();

        $this->assertTrue($normalizer->supportsNormalization(Status::Active));
        $this->assertSame('active', $normalizer->normalize(Status::Active));

        $this->assertTrue($normalizer->supportsDenormalization('active', Status::class));
        $this->assertSame(Status::Active, $normalizer->denormalize('active', Status::class));
    }
}
