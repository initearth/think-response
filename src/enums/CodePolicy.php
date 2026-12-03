<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

enum CodePolicy: string
{
    case STRICT = 'strict';
    case COERCE = 'coerce';

    public static function fromStrict(bool $strict): self
    {
        return $strict ? self::STRICT : self::COERCE;
    }
}
