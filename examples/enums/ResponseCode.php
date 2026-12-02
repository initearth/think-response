<?php

declare(strict_types=1);

namespace app\enums;

use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Contracts\DescribedEnum;

enum ResponseCode: int implements DescribedEnum
{
    case Success          = 200000;
    case Created          = 201001;
    case NoContent        = 204;
    case ValidationFailed = 422001;
    case Unauthorized     = 401007;
    case NotFound         = 404001;
    case BusinessError    = 500001;

    public function responseDescription(EnumDescriptionResolver $descriptions, string $locale = 'enums'): ?string
    {
        return match ($this) {
            self::Success          => '枚举消息：操作成功',
            self::Created          => '枚举消息：创建成功',
            self::NoContent        => '枚举消息：处理成功',
            self::ValidationFailed => '枚举消息：参数校验失败',
            self::Unauthorized     => '枚举消息：令牌已过期',
            self::NotFound         => '枚举消息：数据不存在',
            self::BusinessError    => '枚举消息：业务处理失败',
        };
    }
}
