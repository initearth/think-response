<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

use Initearth\ThinkEnums\enums\HttpStatusCode;

enum ResponseIntent
{
    case SUCCESS;
    case REDIRECT;
    case ERROR;
    case FAIL;

    /**
     * HTTP 状态码到响应意图的唯一分类入口。
     */
    public static function fromHttpStatus(int $httpStatus): self
    {
        return match (true) {
            $httpStatus >= HttpStatusCode::INTERNAL_SERVER_ERROR->value => self::FAIL,
            $httpStatus >= HttpStatusCode::BAD_REQUEST->value => self::ERROR,
            $httpStatus >= 300 => self::REDIRECT,
            default => self::SUCCESS,
        };
    }

    /**
     * 意图对应的默认业务码。
     */
    public function defaultCode(): int
    {
        return match ($this) {
            self::SUCCESS  => HttpStatusCode::OK->value,
            self::REDIRECT => HttpStatusCode::FOUND->value,
            self::ERROR    => HttpStatusCode::BAD_REQUEST->value,
            self::FAIL     => HttpStatusCode::INTERNAL_SERVER_ERROR->value,
        };
    }

    /**
     * 意图覆盖的状态码区间标签，用于错误提示。
     */
    public function rangeLabel(): string
    {
        return match ($this) {
            self::SUCCESS  => '1xx/2xx',
            self::REDIRECT => '3xx',
            self::ERROR    => '4xx',
            self::FAIL     => '5xx',
        };
    }

    /**
     * 响应负载使用的三态状态。
     */
    public function responseStatus(): ResponseStatus
    {
        return match ($this) {
            self::ERROR => ResponseStatus::ERROR,
            self::FAIL  => ResponseStatus::FAIL,
            default     => ResponseStatus::SUCCESS,
        };
    }
}
