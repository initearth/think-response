<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\value\Code;

final class Status
{
    public static function message(int $code, EnumLabeler $labels, string $default = '', string $locale = 'enums'): string
    {
        $status = HttpStatusCode::tryFrom($code);
        if ($status !== null) {
            $translated = EnumLookup::label($status, $labels, $locale);
            if ($translated !== null && trim($translated) !== '') {
                return $translated;
            }

            // 内置文案直接取自上游 HttpStatusCode::MESSAGES，本包不再维护副本。
            $builtIn = HttpStatusCode::MESSAGES[$status->name] ?? null;
            if ($builtIn !== null) {
                return $builtIn;
            }
        }

        return $default !== '' ? $default : '请求处理失败';
    }

    public static function httpPrefix(int $code): int
    {
        return Code::httpStatus($code);
    }

    public static function status(int $code): ResponseStatus
    {
        return Code::status($code);
    }

    public static function businessStatus(int $code): string
    {
        return self::status($code)->value;
    }
}
