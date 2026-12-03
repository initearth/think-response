<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

enum CodePolicy: string
{
    case Strict = 'strict';
    case Coerce = 'coerce';

    public static function fromStrict(bool $strict): self
    {
        return $strict ? self::Strict : self::Coerce;
    }
}
