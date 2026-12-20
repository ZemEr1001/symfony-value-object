<?php

declare(strict_types=1);

namespace ZemEr1001\ValueObject\Tests\Unit\Normalizer;

use PHPUnit\Framework\TestCase;
use ZemEr1001\ValueObject\Exception\ValueObjectCreateException;
use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Tests\Fixture\LocalizedStatus;
use ZemEr1001\ValueObject\Tests\Fixture\Status;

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

    public function testDenormalizeEnumWithDomainNameReportsLocalizedField(): void
    {
        $normalizer = new EnumNormalizer();

        try {
            $normalizer->denormalize('unknown', LocalizedStatus::class);
            $this->fail('Expected ValueObjectCreateException.');
        } catch (ValueObjectCreateException $e) {
            $this->assertSame('статус', $e->getFieldName());
        }
    }
}
