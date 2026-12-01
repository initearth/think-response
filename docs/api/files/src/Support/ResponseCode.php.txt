<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\DescribedEnum;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use InvalidArgumentException;
use think\facade\Lang;
use Throwable;
use ValueError;

final class ResponseCode
{
    public static function value(BackedEnum|int $code): int
    {
        if (!$code instanceof BackedEnum) {
            return $code;
        }

        $value = $code->value;

        if (is_int($value)) {
            return $value;
        }

        if (ctype_digit($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException(sprintf('Enum %s::%s must have an integer-backed value.', $code::class, $code->name));
    }

    public static function normalize(BackedEnum|int $code, bool $strict = false): int
    {
        $value = self::value($code);

        if (self::isValid($value)) {
            return $value;
        }

        if ($strict) {
            throw new InvalidArgumentException(sprintf('Invalid response code: %d', $value));
        }

        return HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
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

    public static function case(string $enumClass, BackedEnum|int $code): ?BackedEnum
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            return null;
        }

        $value = self::value($code);

        if (method_exists($enumClass, 'fromValue')) {
            try {
                $case = $enumClass::fromValue($value);

                return $case instanceof BackedEnum ? $case : null;
            } catch (ValueError) {
                return null;
            }
        }

        foreach ($enumClass::cases() as $case) {
            if ((int) $case->value === $value) {
                return $case;
            }
        }

        return null;
    }

    public static function description(BackedEnum $case, string $locale = 'enums'): ?string
    {
        if ($locale === '') {
            return null;
        }

        $key = strtolower($locale) . '.' . $case::class . '.' . self::valueKey($case->value);

        try {
            $message = Lang::get($key);
        } catch (Throwable) {
            return null;
        }

        return $message !== '' && $message !== $key ? $message : null;
    }

    public static function enumDescription(BackedEnum $case, string $locale = 'enums'): ?string
    {
        return $case instanceof DescribedEnum
            ? $case->responseDescription($locale)
            : null;
    }

    private static function valueKey(int|string $value): string
    {
        return (is_int($value) ? 'i:' : 's:') . $value;
    }
}
