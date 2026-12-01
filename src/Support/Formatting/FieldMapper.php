<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use Initearth\ThinkResponse\Support\ConfigValue;
use think\helper\Arr;

final readonly class FieldMapper
{
    /** @param array<string, mixed> $fields */
    public function __construct(private array $fields)
    {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function map(array $payload): array
    {
        $original = $payload;
        $result   = $payload;
        $removals = [];
        $aliases  = [];

        foreach ($this->fields as $field => $options) {
            $options = is_array($options) ? $options : ['show' => ConfigValue::bool($options)];
            $show    = ConfigValue::bool($options['show'] ?? true);
            $alias   = is_string($options['alias'] ?? null) ? $options['alias'] : $field;

            if (str_contains($field, '.')) {
                if (!Arr::has($original, $field)) {
                    continue;
                }

                if (!$show) {
                    $removals[] = $field;
                    continue;
                }

                if ($alias !== $field) {
                    $removals[]       = $field;
                    $aliases[$alias] = Arr::get($original, $field);
                }

                continue;
            }

            if (!array_key_exists($field, $original)) {
                continue;
            }

            if (!$show) {
                $removals[] = $field;
                continue;
            }

            if ($alias !== $field) {
                $removals[]       = $field;
                $aliases[$alias] = $original[$field];
            }
        }

        foreach ($removals as $field) {
            if (str_contains($field, '.')) {
                Arr::forget($result, $field);
                continue;
            }

            unset($result[$field]);
        }

        foreach ($aliases as $alias => $value) {
            if (str_contains($alias, '.')) {
                Arr::set($result, $alias, $value);
                continue;
            }

            $result[$alias] = $value;
        }

        /** @var array<string, mixed> $result */
        return $result;
    }
}
