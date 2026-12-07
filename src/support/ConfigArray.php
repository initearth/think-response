<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use Initearth\ThinkResponse\exception\ResponseException;

final class ConfigArray
{
    /**
     * @param array<array-key, mixed> $values
     * @return array<string, mixed>
     */
    public static function stringKeys(array $values): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            if (is_string($key)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * 校验配置数组的键均在白名单内，否则抛出 ResponseException。
     *
     * @param array<array-key, mixed> $values
     * @param list<string> $allowed
     */
    public static function assertAllowedKeys(array $values, array $allowed, string $context): void
    {
        foreach ($values as $key => $_) {
            if (!in_array($key, $allowed, true)) {
                throw new ResponseException(sprintf('Unknown %s key: %s', $context, $key));
            }
        }
    }
}
