<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Support\ConfigValue;
use Throwable;

final readonly class ExceptionConfig
{
    /**
     * @param array<class-string<Throwable>, ExceptionMapping> $map
     */
    public function __construct(
        public bool $enable,
        public bool $override,
        public bool $always,
        public ?bool $debug,
        public bool $debugDetail,
        public bool $mapMerge,
        public array $map,
    ) {
    }

    /**
     * @param array<string, mixed>      $config
     * @param array<string, mixed>|null $configured
     */
    public static function fromArray(array $config, CodePolicy $codePolicy, ?array $configured = null): self
    {
        $configured ??= $config;
        $mapSource = array_key_exists('map', $configured) && !ConfigValue::bool($config['map_merge'] ?? null, true)
            ? $configured['map']
            : ($config['map'] ?? []);

        $debug = $config['debug'] ?? null;

        return new self(
            ConfigValue::bool($config['enable'] ?? null, true),
            ConfigValue::bool($config['override'] ?? null),
            ConfigValue::bool($config['always'] ?? null),
            $debug === null ? null : ConfigValue::bool($debug),
            ConfigValue::bool($config['debug_detail'] ?? null),
            ConfigValue::bool($config['map_merge'] ?? null, true),
            self::map($mapSource, $codePolicy),
        );
    }

    /**
     * @return array<class-string<Throwable>, ExceptionMapping>
     */
    private static function map(mixed $source, CodePolicy $codePolicy): array
    {
        if (!is_array($source)) {
            return [];
        }

        $map = [];
        foreach ($source as $class => $options) {
            if (!is_string($class) || !is_a($class, Throwable::class, true)) {
                continue;
            }

            /** @var class-string<Throwable> $class */
            $map[$class] = ExceptionMapping::fromArray($options, $codePolicy);
        }

        return $map;
    }
}
