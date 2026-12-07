<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Throwable;

/**
 * 枚举 case 查询与描述解析工具。
 *
 * 供响应格式化链路内部使用：按业务码定位枚举 case，并解析其本地化描述。
 */
final class EnumLookup
{
    /**
     * 枚举值索引：枚举类 => backing value => case。
     *
     * @var array<class-string, array<string, BackedEnum>>
     */
    private static array $index = [];

    /**
     * 枚举类探测结果缓存：枚举类 => [收窄后的枚举类, tryFromValue 调用器]。
     *
     * 探测只依赖类定义，进程内不会变化，因此每个枚举类只探测一次：
     * 之后直接复用缓存，不再逐次回访类反射。
     *
     * @var array<string, array{class: (class-string<BackedEnum>)|null, tryFromValue: (callable(int|string): mixed)|null}>
     */
    private static array $probe = [];

    /**
     * case 名可读回退缓存：枚举类|case 名 => 文案。
     *
     * @var array<string, string>
     */
    private static array $fallbacks = [];

    public static function case(string $enumClass, BackedEnum|int|string $code): ?BackedEnum
    {
        $probe = self::probe($enumClass);
        $class = $probe['class'];
        if ($class === null) {
            return null;
        }

        // 枚举实例直接取 backing value，兼容 string-backed 枚举。
        // 不经过 Code::value()：那是「解析响应码」语义，
        // 在「查枚举 case」的查询路径上抛异常属于误用。
        $value = $code instanceof BackedEnum ? $code->value : $code;

        $tryFromValue = $probe['tryFromValue'];
        if ($tryFromValue !== null) {
            try {
                $case = $tryFromValue($value);

                return $case instanceof BackedEnum ? $case : null;
            } catch (Throwable) {
                return null;
            }
        }

        return self::index($class)[self::key($value)] ?? null;
    }

    /**
     * 受控地读取文案。
     *
     * 上游严格缺文案模式会抛 MissingLabelException，此处视为「无文案」，
     * 避免渲染响应时因文案缺失而整体失败。
     */
    public static function label(BackedEnum $case, EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        if ($locale === '') {
            return null;
        }

        try {
            return $labels->label($case, $locale);
        } catch (Throwable) {
            return null;
        }
    }

    public static function description(BackedEnum $case, EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        return self::label($case, $labels, $locale);
    }

    public static function enumDescription(BackedEnum $case, EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        if ($case instanceof DescribedEnum) {
            try {
                return $case->responseDescription($labels, $locale);
            } catch (Throwable) {
                return null;
            }
        }

        if ($case instanceof EnhancedEnum) {
            return self::description($case, $labels, $locale);
        }

        return null;
    }

    /**
     * case 名的可读回退。
     *
     * 与上游 EnumI18n 的回退算法保持一致（MB_CASE_TITLE），
     * 避免同一枚举在两包中出现不同的可读名。
     */
    public static function fallback(BackedEnum $case): string
    {
        $key = $case::class . '|' . $case->name;

        return self::$fallbacks[$key] ??= mb_convert_case(
            str_replace('_', ' ', $case->name),
            MB_CASE_TITLE,
            'UTF-8'
        );
    }

    /**
     * 清除全部缓存。
     *
     * 常驻内存场景下，枚举类集合在进程生命周期内不会改变，通常无需调用；
     * 当运行时动态加载枚举类时可主动调用。
     */
    public static function flush(): void
    {
        self::$index = [];
        self::$probe = [];
        self::$fallbacks = [];
    }

    /**
     * 探测并缓存枚举类的可用性与值查找方式。
     *
     * @return array{class: (class-string<BackedEnum>)|null, tryFromValue: (callable(int|string): mixed)|null}
     */
    private static function probe(string $enumClass): array
    {
        if (isset(self::$probe[$enumClass])) {
            return self::$probe[$enumClass];
        }

        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            return self::$probe[$enumClass] = ['class' => null, 'tryFromValue' => null];
        }

        $tryFromValue = null;
        if (method_exists($enumClass, 'tryFromValue')) {
            // 在收窄作用域内绑定调用器：探测结果随缓存复用，
            // 后续查询不再逐次回访类反射。
            $resolved = $enumClass;

            $tryFromValue = static fn (int|string $value): mixed => $resolved::tryFromValue($value);
        }

        return self::$probe[$enumClass] = ['class' => $enumClass, 'tryFromValue' => $tryFromValue];
    }

    /**
     * 建立并缓存枚举值索引。
     *
     * @param class-string $enumClass
     * @return array<string, BackedEnum>
     */
    private static function index(string $enumClass): array
    {
        if (isset(self::$index[$enumClass])) {
            return self::$index[$enumClass];
        }

        $index = [];
        foreach ($enumClass::cases() as $case) {
            $index[self::key($case->value)] = $case;
        }

        return self::$index[$enumClass] = $index;
    }

    /**
     * 索引键：区分 int 与 string backing，避免数字字符串与整数互相命中。
     */
    private static function key(int|string $value): string
    {
        return (is_int($value) ? 'i:' : 's:') . $value;
    }
}
