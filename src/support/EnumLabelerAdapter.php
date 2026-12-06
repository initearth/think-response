<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;

/**
 * 把 think-enums 的 EnumI18n 适配为 think-response 的 EnumLabeler。
 *
 * 透传上游 tryLabel()：只在语言包或枚举内置文案命中时返回文案，
 * 不再用字符串比较反推文案来源，避免真实翻译被误判为未翻译。
 */
final readonly class EnumLabelerAdapter implements EnumLabeler
{
    public function __construct(private EnumI18n $i18n)
    {
    }

    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        return $this->i18n->tryLabel($case, $locale);
    }
}
