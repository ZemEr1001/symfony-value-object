<?php

namespace ZemEr1001\ValueObject\ValueObject\Contract\Date;

interface DateConvertToString
{
    public function toString(string $format = 'Y-m-d H:i:s'): string;
}
