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
        if (!is_string($accept)) {
            return false;
        }

        foreach (explode(',', $accept) as $entry) {
            $parts = explode(';', $entry);
            $mediaType = strtolower(trim($parts[0]));
            $quality = 1.0;

            foreach (array_slice($parts, 1) as $parameter) {
                if (preg_match('/^\s*q\s*=\s*([0-9.]+)\s*$/i', $parameter, $matches) === 1) {
                    $quality = (float) $matches[1];
                }
            }

            if ($quality <= 0.0) {
                continue;
            }

            if (self::isJsonMediaType($mediaType)) {
                return true;
            }
        }

        return false;
    }

    private static function isJsonMediaType(string $mediaType): bool
    {
        return match (true) {
            $mediaType === 'application/json',
            $mediaType === 'text/json',
            str_ends_with($mediaType, '+json') => true,
            default => false,
        };
    }
}
