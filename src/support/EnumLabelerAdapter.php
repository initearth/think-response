<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;

/**
 * 把 think-enums 的 EnumI18n 适配为 think-response 的 EnumLabeler。
 *
 * EnumI18n::label() 始终返回字符串（未命中时回退为 case 名格式化文案），
 * 适配器把回退文案还原为 null，保持 think-response "无翻译则返回 null" 的语义。
 */
final readonly class EnumLabelerAdapter implements EnumLabeler
{
    public function __construct(private EnumI18n $i18n)
    {
    }

    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        $label = $this->i18n->label($case, $locale);
        $fallback = ucwords(strtolower(str_replace('_', ' ', $case->name)));

        return $label === $fallback ? null : $label;
    }
}
