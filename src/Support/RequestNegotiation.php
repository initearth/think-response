<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use think\Request;

final class RequestNegotiation
{
    public static function wantsJson(Request $request): bool
    {
        if ($request->isJson() || $request->isAjax()) {
            return true;
        }

        return str_contains(strtolower((string) $request->header('accept', '')), 'json');
    }

    public static function wantsHtml(Request $request): bool
    {
        return !self::wantsJson($request);
    }
}
