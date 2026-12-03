<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

enum ResponseIntent
{
    case SUCCESS;
    case REDIRECT;
    case ERROR;
    case FAIL;
}
