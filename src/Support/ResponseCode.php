<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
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
            return HttpStatusCode::hasValue($code, true);
        }

        if ($code >= 100000 && $code <= 599999) {
            return HttpStatusCode::hasValue(intdiv($code, 1000), true);
        }

        return false;
    }

    public static function httpStatus(BackedEnum|int $code): int
    {
        $value = self::value($code);
        $prefix = $value >= 100000 ? intdiv($value, 1000) : $value;

        if (!HttpStatusCode::hasValue($prefix, true)) {
            return HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        }

        return (int) HttpStatusCode::fromValue($prefix)->value;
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
                return $enumClass::fromValue($value);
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
        if (!method_exists($case, 'description') || $locale === '') {
            return null;
        }

        $key = strtolower($locale . '.' . $case::class . '.' . $case->value);

        try {
            $message = Lang::get($key);
            if ($message === '' || $message === $key) {
                return null;
            }

            return $case->description($locale);
        } catch (Throwable) {
            return null;
        }
    }

    public static function fromCase(string $enumClass, string $caseName): int
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            throw new InvalidArgumentException(sprintf('%s is not a backed enum.', $enumClass));
        }

        if (method_exists($enumClass, 'fromName')) {
            try {
                return self::value($enumClass::fromName($caseName));
            } catch (ValueError) {
                throw new InvalidArgumentException(sprintf('%s::%s is not a valid enum case.', $enumClass, $caseName));
            }
        }

        $constant = $enumClass . '::' . $caseName;
        if (!defined($constant)) {
            throw new InvalidArgumentException(sprintf('%s::%s is not a valid enum case.', $enumClass, $caseName));
        }

        $case = constant($constant);
        if (!$case instanceof BackedEnum) {
            throw new InvalidArgumentException(sprintf('%s::%s is not a backed enum case.', $enumClass, $caseName));
        }

        return self::value($case);
    }
}
