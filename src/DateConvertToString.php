<?php

namespace ZemEr1001\ValueObject;

interface DateConvertToString
{
    public function toString(string $format = 'Y-m-d H:i:s'): string;
}
