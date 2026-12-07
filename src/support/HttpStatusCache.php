<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\enums\ResponseStatus;

/**
 * HTTP 状态码解析缓存。
 *
 * 业务码前缀 -> HTTP 状态码、HTTP 状态码 -> 响应状态都是纯函数关系，
 * 解析一次后缓存，避免每次解析业务码都回访上游枚举索引。
 *
 * 只缓存上游已知的 HTTP 状态码，缓存条目数因此有界，不会被异常输入撑大。
 */
final class HttpStatusCache
{
    /**
     * 业务码前缀 -> HTTP 状态码。
     *
     * @var array<int, int>
     */
    private static array $httpStatus = [];

    /**
     * HTTP 状态码 -> 响应状态。
     *
     * @var array<int, ResponseStatus>
     */
    private static array $responseStatus = [];

    /**
     * 业务码前缀对应的 HTTP 状态码；前缀不是已知 HTTP 状态码时返回 null。
     */
    public static function httpStatus(int $prefix): ?int
    {
        if (isset(self::$httpStatus[$prefix])) {
            return self::$httpStatus[$prefix];
        }

        if (!HttpStatusCode::hasValue($prefix)) {
            return null;
        }

        return self::$httpStatus[$prefix] = HttpStatusCode::fromValue($prefix)->value;
    }

    /**
     * HTTP 状态码对应的响应状态。
     */
    public static function responseStatus(int $httpStatus): ResponseStatus
    {
        if (isset(self::$responseStatus[$httpStatus])) {
            return self::$responseStatus[$httpStatus];
        }

        $status = match (true) {
            $httpStatus >= HttpStatusCode::BAD_REQUEST->value
                && $httpStatus < HttpStatusCode::INTERNAL_SERVER_ERROR->value => ResponseStatus::ERROR,
            $httpStatus >= HttpStatusCode::INTERNAL_SERVER_ERROR->value => ResponseStatus::FAIL,
            default => ResponseStatus::SUCCESS,
        };

        if ($httpStatus >= 100 && $httpStatus <= 599) {
            self::$responseStatus[$httpStatus] = $status;
        }

        return $status;
    }

    /**
     * 清除全部缓存。
     *
     * 常驻内存场景（Swoole / Workerman）下，进程不会因 PHP-FPM 每次请求重置，
     * 通常无需调用；当上游枚举表变更时可主动调用以强制重建缓存。
     */
    public static function flush(): void
    {
        self::$httpStatus = [];
        self::$responseStatus = [];
    }
}
