<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\exception\ResponseException;

final readonly class Code
{
    private function __construct(
        public int $value,
        public int $httpStatus,
        public ResponseStatus $status,
    ) {
    }

    public static function value(BackedEnum|int $code): int
    {
        if (!$code instanceof BackedEnum) {
            return $code;
        }

        if (!is_int($code->value)) {
            throw new ResponseException(sprintf(
                'Enum %s::%s must have an integer-backed value.',
                $code::class,
                $code->name
            ));
        }

        return $code->value;
    }

    public static function isValid(int $code): bool
    {
        if ($code >= 100 && $code <= 599) {
            return HttpStatusCode::hasValue($code);
        }

        if ($code >= 100000 && $code <= 599999) {
            return HttpStatusCode::hasValue(self::prefix($code));
        }

        return false;
    }

    public static function httpStatus(BackedEnum|int $code): int
    {
        $prefix = self::prefix(self::value($code));

        if (!HttpStatusCode::hasValue($prefix)) {
            return HttpStatusCode::INTERNAL_SERVER_ERROR->value;
        }

        return HttpStatusCode::fromValue($prefix)->value;
    }

    public static function status(BackedEnum|int $code): ResponseStatus
    {
        return self::statusFromHttp(self::httpStatus($code));
    }

    public static function parse(BackedEnum|int $value, CodePolicy $policy = CodePolicy::STRICT): self
    {
        $code = self::value($value);

        // 前缀只计算一次：业务码前三位即 HTTP 状态码。
        $prefix = self::prefix($code);
        $valid  = ($code >= 100 && $code <= 599) || ($code >= 100000 && $code <= 599999);

        if (!$valid || !HttpStatusCode::hasValue($prefix)) {
            if ($policy === CodePolicy::STRICT) {
                throw new ResponseException(sprintf('Invalid response code: %d', $code));
            }

            $code   = HttpStatusCode::INTERNAL_SERVER_ERROR->value;
            $prefix = HttpStatusCode::INTERNAL_SERVER_ERROR->value;
        }

        $httpStatus = HttpStatusCode::fromValue($prefix)->value;

        return new self($code, $httpStatus, self::statusFromHttp($httpStatus));
    }

    public static function forIntent(
        BackedEnum|int $value,
        ResponseIntent $intent,
        CodePolicy $policy = CodePolicy::STRICT
    ): self {
        $code = self::parse($value, $policy);

        if (self::matchesIntent($code->httpStatus, $intent)) {
            return $code;
        }

        if ($policy === CodePolicy::STRICT) {
            throw new ResponseException(sprintf(
                '%s() requires a %s response code, got %d.',
                strtolower($intent->name),
                self::intentRange($intent),
                self::value($value)
            ));
        }

        return self::parse(match ($intent) {
            ResponseIntent::SUCCESS  => 200,
            ResponseIntent::REDIRECT => 302,
            ResponseIntent::ERROR    => 400,
            ResponseIntent::FAIL     => 500,
        }, $policy);
    }

    public function isSuccess(): bool
    {
        return $this->status === ResponseStatus::SUCCESS;
    }

    /**
     * 业务码前缀：6 位码取前三位作为 HTTP 状态码，3 位码即其本身。
     */
    private static function prefix(int $code): int
    {
        return $code >= 100000 ? intdiv($code, 1000) : $code;
    }

    private static function statusFromHttp(int $httpStatus): ResponseStatus
    {
        return match (true) {
            $httpStatus >= HttpStatusCode::BAD_REQUEST->value
                && $httpStatus < HttpStatusCode::INTERNAL_SERVER_ERROR->value => ResponseStatus::ERROR,
            $httpStatus >= HttpStatusCode::INTERNAL_SERVER_ERROR->value => ResponseStatus::FAIL,
            default => ResponseStatus::SUCCESS,
        };
    }

    private static function matchesIntent(int $httpStatus, ResponseIntent $intent): bool
    {
        return match ($intent) {
            ResponseIntent::SUCCESS  => $httpStatus >= 100 && $httpStatus < 300,
            ResponseIntent::REDIRECT => $httpStatus >= 300 && $httpStatus < 400,
            ResponseIntent::ERROR    => $httpStatus >= 400 && $httpStatus < 500,
            ResponseIntent::FAIL     => $httpStatus >= 500 && $httpStatus < 600,
        };
    }

    private static function intentRange(ResponseIntent $intent): string
    {
        return match ($intent) {
            ResponseIntent::SUCCESS  => '1xx/2xx',
            ResponseIntent::REDIRECT => '3xx',
            ResponseIntent::ERROR    => '4xx',
            ResponseIntent::FAIL     => '5xx',
        };
    }
}
