<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\EnhancedEnum;
use Initearth\ThinkEnums\HttpStatusCode;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\enums\ResponseStatus;
use InvalidArgumentException;
use Throwable;

final class ResponseCode
{
    public static function value(BackedEnum|int $code): int
    {
        if (!$code instanceof BackedEnum) {
            return $code;
        }

        if (!is_int($code->value)) {
            throw new InvalidArgumentException(sprintf('Enum %s::%s must have an integer-backed value.', $code::class, $code->name));
        }

        return $code->value;
    }

    public static function isValid(int $code): bool
    {
        if ($code >= 100 && $code <= 599) {
            return HttpStatusCode::hasValue($code);
        }

        if ($code >= 100000 && $code <= 599999) {
            return HttpStatusCode::hasValue(intdiv($code, 1000));
        }

        return false;
    }

    public static function httpStatus(BackedEnum|int $code): int
    {
        $value = self::value($code);
        $prefix = $value >= 100000 ? intdiv($value, 1000) : $value;

        if (!HttpStatusCode::hasValue($prefix)) {
            return HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        }

        return HttpStatusCode::fromValue($prefix)->value;
    }

    public static function status(BackedEnum|int $code): ResponseStatus
    {
        $httpStatus = self::httpStatus($code);

        return match (true) {
            $httpStatus >= HttpStatusCode::HTTP_BAD_REQUEST->value
                && $httpStatus < HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value => ResponseStatus::Error,
            $httpStatus >= HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value => ResponseStatus::Fail,
            default => ResponseStatus::Success,
        };
    }

    public static function case(string $enumClass, BackedEnum|int|string $code): ?BackedEnum
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            return null;
        }

        $value = is_string($code) ? $code : self::value($code);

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
