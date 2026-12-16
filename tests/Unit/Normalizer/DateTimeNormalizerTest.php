<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use ZemEr1001\ValueObject\Normalizer\DateTimeNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\ValueObject\CreatedAt;
use PHPUnit\Framework\TestCase;

final class DateTimeNormalizerTest extends TestCase
{
    public function testNormalizeAndDenormalize(): void
    {
        $normalizer = new DateTimeNormalizer();
        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');

        $this->assertTrue($normalizer->supportsNormalization($createdAt));
        $this->assertSame('2024-05-01 12:30:00', $normalizer->normalize($createdAt));

        $this->assertTrue($normalizer->supportsDenormalization('2024-05-01 12:30:00', CreatedAt::class));
        $restored = $normalizer->denormalize('2024-05-01 12:30:00', CreatedAt::class);

        $this->assertInstanceOf(CreatedAt::class, $restored);
        $this->assertSame('2024-05-01 12:30:00', $restored->toString());
    }

    public function testNormalizeWithCustomFormat(): void
    {
        $normalizer = new DateTimeNormalizer();
        $createdAt = CreatedAt::fromString('2024-05-01 12:30:00');

        $this->assertSame(
            '2024-05-01',
            $normalizer->normalize($createdAt, context: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])
        );
    }
}
