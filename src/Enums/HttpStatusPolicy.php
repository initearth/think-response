<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Enums;

use InvalidArgumentException;

enum HttpStatusPolicy: string
{
    case Strict    = 'strict';
    case Always200 = 'always_200';
    case Always500 = 'always_500';

    public static function fromValue(string $value): self
    {
        return match ($value) {
            'strict'     => self::Strict,
            'always_200' => self::Always200,
            'always_500' => self::Always500,
            default => throw new InvalidArgumentException(
                'response.http_status must be strict, always_200 or always_500.'
            ),
        };
    }
}
