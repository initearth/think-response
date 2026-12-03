<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

enum ResponseStatus: string implements EnhancedEnum
{
    use EnumEnhance;

    case SUCCESS = 'success';
    case ERROR   = 'error';
    case FAIL    = 'fail';
}
