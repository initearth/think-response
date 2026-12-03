<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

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
}
