<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Enums;

use Initearth\enum\think\support\traits\EnumEnhance;

enum ResponseStatus: string
{
    use EnumEnhance;

    case Success = 'success';
    case Error   = 'error';
    case Fail    = 'fail';
}
