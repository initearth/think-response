<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use BackedEnum;
use InvalidArgumentException;

final class EnumRegistry
{
    /** @var array<class-string<BackedEnum>, true> */
    private static array $enums = [];

    /**
     * @param class-string $enumClass
     */
    public static function register(string $enumClass): void
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
            throw new InvalidArgumentException(sprintf('%s must be a backed enum class.', $enumClass));
        }

        self::$enums[$enumClass] = true;
    }

    /**
     * @return list<class-string<BackedEnum>>
     */
    public static function enums(): array
    {
        return array_keys(self::$enums);
    }

    public static function clear(): void
    {
        self::$enums = [];
    }
}
