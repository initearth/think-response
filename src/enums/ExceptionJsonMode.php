<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

enum ExceptionJsonMode: string
{
    case NEGOTIATE = 'negotiate';
    case ALWAYS = 'always';
    case NEVER = 'never';
}
