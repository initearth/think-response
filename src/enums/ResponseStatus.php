<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

use Initearth\ThinkEnums\EnhancedEnum;
use Initearth\ThinkEnums\EnumEnhance;

enum ResponseStatus: string implements EnhancedEnum
{
    use EnumEnhance;

    case Success = 'success';
    case Error   = 'error';
    case Fail    = 'fail';
}
