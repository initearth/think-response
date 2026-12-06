<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;

/**
 * 把 think-enums 的 EnumI18n 适配为 think-response 的 EnumLabeler。
 *
 * EnumI18n::label() 的回退链为「语言包 → defaultMessages → case 名格式化」。
 * 纯 case 名回退不代表有文案，返回 null；defaultMessages 是枚举自带文案，视为有效 label。
 */
final readonly class EnumLabelerAdapter implements EnumLabeler
{
    public function __construct(private EnumI18n $i18n)
    {
    }

    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        $label = $this->i18n->label($case, $locale);

        // 使用与上游 EnumI18n::label() 缺失标签回退完全一致的算法，
        // 避免大小写规则差异把真实翻译误判为「未翻译」。
        if ($label === mb_convert_case(str_replace('_', ' ', $case->name), MB_CASE_TITLE, 'UTF-8')) {
            return null;
        }

        return $label;
    }
}
