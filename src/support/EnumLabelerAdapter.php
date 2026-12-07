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
 * 缓存键纳入当前语言集，语言集切换时清空缓存，避免多语言 API
 * 或常驻进程按请求切换语言后返回上一语言的陈旧文案。
 */
final class EnumLabelerAdapter implements EnumLabeler
{
    /** @var array<string, string> */
    private array $cache = [];

    private string $langset = '';

    public function __construct(private EnumI18n $i18n)
    {
    }

    public function label(BackedEnum $case, string $locale = 'enums'): ?string
    {
        // 兼容 think-enums < 1.4：旧版没有 langset() 访问器，
        // 此时缓存键退化为分组名+case，与旧版行为一致。
        $langset = method_exists($this->i18n, 'langset') ? $this->i18n->langset() : '';
        if ($langset !== $this->langset) {
            $this->langset = $langset;
            $this->cache = [];
        }

        $key = $langset . '|' . $locale . '|' . $case::class . '|' . $case->name;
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
