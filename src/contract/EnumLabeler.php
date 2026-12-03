<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use BackedEnum;

/**
 * 枚举描述适配契约：think-response 内部只依赖此接口。
 */
interface EnumLabeler
{
    /**
     * 返回 case 的文案；未配置翻译时返回 null。
     */
    public function label(BackedEnum $case, string $locale = 'enums'): ?string;
}
