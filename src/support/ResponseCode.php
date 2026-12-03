<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\value\Code;
use Throwable;

final class ResponseCode
{
    public static function case(string $enumClass, BackedEnum|int|string $code): ?BackedEnum
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            return null;
        }

        $value = is_string($code) ? $code : Code::value($code);

        if (method_exists($enumClass, 'tryFromValue')) {
            try {
                $case = $enumClass::tryFromValue($value);

                return $case instanceof BackedEnum ? $case : null;
            } catch (Throwable) {
                return null;
            }
        }

        foreach ($enumClass::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }

        return null;
    }

    public static function description(BackedEnum $case, EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        if ($locale === '') {
            return null;
        }

        try {
            return $labels->label($case, $locale);
        } catch (Throwable) {
            return null;
        }
    }

    public static function enumDescription(BackedEnum $case, EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        if ($case instanceof DescribedEnum) {
            return $case->responseDescription($labels, $locale);
        }

        if ($case instanceof EnhancedEnum) {
            return self::description($case, $labels, $locale);
        }

        return null;
    }

    public static function fallback(BackedEnum $case): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $case->name)));
    }
}
