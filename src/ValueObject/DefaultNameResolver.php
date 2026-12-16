<?php

namespace ZemEr1001\ValueObject\ValueObject;

use ReflectionClass;

trait DefaultNameResolver
{
    public const string DOMAIN_NAME = 'undefined';

    public static function getName(): string
    {
        return trim((string) preg_replace('/([A-Z])/', ' $1', new ReflectionClass(static::class)->getShortName()));
    }

    public static function getDomainName(): string
    {
        if (static::DOMAIN_NAME !== self::DOMAIN_NAME) {
            return static::DOMAIN_NAME;
        }
        return static::getName();
    }

}