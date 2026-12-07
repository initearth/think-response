<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;

/**
 * 无文案适配器：枚举文案服务不可用时的降级实现。
 *
 * 恒返回 null，让响应链路继续走 `Status::MESSAGES` 与 `default_message` 兜底，
 * 而不是因为缺少 think-enums 的 EnumI18n 绑定就让整条响应失败。
 */
final readonly class NullEnumLabeler implements EnumLabeler
{
    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        return null;
    }
}
