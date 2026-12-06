<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

enum ResponseStatus: string implements EnhancedEnum
{
    use EnumEnhance;

    case SUCCESS = 'success';
    case ERROR   = 'error';
    case FAIL    = 'fail';

    /**
     * 内置中文文案，按 case name 索引。
     *
     * 作为 `default_message` 配置缺省时的兜底来源；语言包按 case 名覆盖，优先级更高。
     */
    public const array MESSAGES = [
        'SUCCESS' => '操作成功',
        'ERROR'   => '请求处理失败',
        'FAIL'    => '操作失败',
    ];

    /**
     * 内置文案，按 case name 索引；语言包按 case 名覆盖，优先级更高。
     *
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? self::MESSAGES : [];
    }
}
