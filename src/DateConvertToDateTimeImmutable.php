<?php

namespace ZemEr1001\ValueObject;

use DateTimeImmutable;

interface DateConvertToDateTimeImmutable
{
    public function toDateTime(): DateTimeImmutable;
}
