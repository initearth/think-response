<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Enums;

enum CodePolicy: string
{
    case Strict = 'strict';
    case Coerce = 'coerce';
}
