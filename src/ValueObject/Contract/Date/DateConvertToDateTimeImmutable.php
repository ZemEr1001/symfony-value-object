<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Date;

use DateTimeImmutable;

interface DateConvertToDateTimeImmutable
{
    public function toDateTime(): DateTimeImmutable;
}
