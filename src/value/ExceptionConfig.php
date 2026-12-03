<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use Initearth\ThinkResponse\enums\CodePolicy;
use InvalidArgumentException;
use Throwable;

final readonly class ExceptionConfig
{
    private const array ALLOWED_KEYS = [
        'enable', 'override', 'always', 'debug', 'debug_detail', 'map_merge', 'map',
    ];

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
     * @param array<string, mixed> $config
     * @param array<string, mixed> $defaults
     */
    public static function fromArray(array $config, CodePolicy $codePolicy, array $defaults = []): self
    {
        foreach ($config as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response.exception config key: %s', $key));
            }
        }

        $debug = array_key_exists('debug', $config) ? $config['debug'] : ($defaults['debug'] ?? null);
        if ($debug !== null && !is_bool($debug)) {
            throw new InvalidArgumentException('response.exception.debug must be a boolean or null.');
        }

        $mapMerge  = self::boolean($config, $defaults, 'map_merge', true);
        $defaultMap = self::map(is_array($defaults['map'] ?? null) ? $defaults['map'] : [], $codePolicy);
        $rawMap    = $config['map'] ?? [];
        if (!is_array($rawMap)) {
            throw new InvalidArgumentException('response.exception.map must be an array.');
        }

        $mapSource = $mapMerge
            ? array_replace($defaultMap, self::map($rawMap, $codePolicy))
            : self::map($rawMap, $codePolicy);

        return new self(
            self::boolean($config, $defaults, 'enable', true),
            self::boolean($config, $defaults, 'override', false),
            self::boolean($config, $defaults, 'always', false),
            $debug,
            self::boolean($config, $defaults, 'debug_detail', false),
            $mapMerge,
            $mapSource
        );
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $defaults
     */
    private static function boolean(array $config, array $defaults, string $key, bool $default): bool
    {
        $value = array_key_exists($key, $config) ? $config[$key] : ($defaults[$key] ?? $default);
        if (!is_bool($value)) {
            throw new InvalidArgumentException(sprintf('response.exception.%s must be a boolean.', $key));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $source
     * @return array<class-string<Throwable>, ExceptionMapping>
     */
    private static function map(array $source, CodePolicy $codePolicy): array
    {
        $map = [];
        foreach ($source as $class => $options) {
            if (!is_string($class) || !is_a($class, Throwable::class, true)) {
                continue;
            }

            /** @var class-string<Throwable> $class */
            $map[$class] = ExceptionMapping::fromArray(
                is_array($options) ? $options : [],
                $codePolicy
            );
        }

        return $map;
    }
}
