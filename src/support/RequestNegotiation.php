<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use think\Request;

final class RequestNegotiation
{
    public static function wantsJson(Request $request): bool
    {
        if ($request->isJson() || $request->isAjax()) {
            return true;
        }

        $accept = $request->header('accept', '');

        return str_contains(is_string($accept) ? strtolower($accept) : '', 'json');
    }
}
