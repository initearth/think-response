<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Enums;

enum HttpStatusPolicy: string
{
    case Strict    = 'strict';
    case Always200 = 'always_200';
    case Always500 = 'always_500';
}
