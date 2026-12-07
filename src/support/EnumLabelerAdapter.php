<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\contract\EnumLabeler;

/**
 * 把 think-enums 的 EnumI18n 适配为 think-response 的 EnumLabeler。
 *
 * 透传上游 tryLabel() 的语义：只在语言包或枚举内置文案命中时返回文案，
 * 不把字符串回退误判为真实翻译。上游 tryLabel() 为区分「有文案」与
 * 「纯 case 名回退」刻意不读自身缓存，这里对成功结果做一层薄缓存，
 * 避免同一 case 在适配器实例生命周期内被重复解析；null 不缓存，
 * 以免语言包在运行期补齐后仍被永久判为无文案。
 * 缓存生命周期与 EnumI18n 实例一致，语言集切换由宿主重建适配器。
 */
final class EnumLabelerAdapter implements EnumLabeler
{
    /** @var array<string, string> */
    private array $cache = [];

    public function __construct(private EnumI18n $i18n)
    {
    }

    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        $key = $locale . '|' . $case::class . '|' . $case->name;
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $label = $this->i18n->tryLabel($case, $locale);
        if ($label !== null) {
            $this->cache[$key] = $label;
        }

        return $label;
    }
}
