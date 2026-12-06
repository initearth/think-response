<?php

declare(strict_types=1);

namespace app\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

/**
 * 项目自定义业务码示例：6 位码前三位为 HTTP 状态码。
 *
 * 内置的 Initearth\ThinkResponse\enums\ResponseCode 已覆盖常用基础码，
 * 这里只演示如何扩展项目专属的码值与文案。
 */
enum BizCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LOGIN_SUCCESS = 200101;
    case INVALID_TOKEN = 401005;
    case ORDER_MISSING = 404002;
    case SERVER_BUSY   = 503001;

    /**
     * 语言包未命中时的兜底文案，可省略。
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'LOGIN_SUCCESS' => '登录成功',
            'INVALID_TOKEN' => '登录已过期',
            'ORDER_MISSING' => '订单不存在',
            'SERVER_BUSY'   => '服务繁忙',
        ] : [];
    }
}
