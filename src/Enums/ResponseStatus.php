<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Enums;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum ResponseStatus: string implements EnhancedEnum
{
    use EnumEnhance;

    case Success = 'success';
    case Error   = 'error';
    case Fail    = 'fail';
}
