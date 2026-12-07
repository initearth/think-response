<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use Initearth\ThinkResponse\support\ConfigArray;

/**
 * 包内默认配置来源。
 *
 * 默认配置在进程内只解析一次并缓存，避免每次构造配置对象都重新载入配置文件。
 * 返回的是只读快照：调用方修改返回值不会影响缓存内容。
 */
final class DefaultConfig
{
    /** @var array<string, mixed>|null */
    private static ?array $cached = null;

    /**
     * @return array<string, mixed> 默认配置的字符串键快照
     */
    public static function all(): array
    {
        if (self::$cached === null) {
            $defaults = require dirname(__DIR__) . '/config.php';
            self::$cached = is_array($defaults) ? ConfigArray::stringKeys($defaults) : [];
        }

        return self::$cached;
    }

    /**
     * 清除默认配置缓存。
     *
     * 通常无需调用；当测试中动态修改 config.php 或运行时热更新配置时使用。
     */
    public static function flush(): void
    {
        self::$cached = null;
    }
}
