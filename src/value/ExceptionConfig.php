<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\enums\ExceptionJsonMode;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\ConfigArray;
use Throwable;

final readonly class ExceptionConfig
{
    private const array ALLOWED_KEYS = ['enable', 'handler', 'json_mode', 'debug', 'map'];

    /**
     * @param array<class-string<Throwable>, ExceptionMapping> $map
     */
    private function __construct(
        public bool $enable,
        public ExceptionHandlerPolicy $handler,
        public ExceptionJsonMode $jsonMode,
        public ?bool $debug,
        public array $map,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $defaults
     */
    public static function fromArray(array $config, CodePolicy $codePolicy, array $defaults = []): self
    {
        ConfigArray::assertAllowedKeys($config, self::ALLOWED_KEYS, 'response.exception config');

        $handlerValue = array_key_exists('handler', $config) ? $config['handler'] : ($defaults['handler'] ?? 'auto');
        $handler      = ExceptionHandlerPolicy::tryFrom(is_string($handlerValue) ? $handlerValue : '');
        if ($handler === null) {
            throw new ResponseException('response.exception.handler must be auto, replace or skip.');
        }

        $modeValue = array_key_exists('json_mode', $config) ? $config['json_mode'] : ($defaults['json_mode'] ?? 'negotiate');
        $jsonMode = ExceptionJsonMode::tryFrom(is_string($modeValue) ? $modeValue : '');
        if ($jsonMode === null) {
            throw new ResponseException('response.exception.json_mode must be negotiate, always or never.');
        }

        $debug = array_key_exists('debug', $config) ? $config['debug'] : ($defaults['debug'] ?? null);
        if ($debug !== null && !is_bool($debug)) {
            throw new ResponseException('response.exception.debug must be a boolean or null.');
        }

        $rawMap = array_key_exists('map', $config) ? $config['map'] : ($defaults['map'] ?? []);
        if (!is_array($rawMap)) {
            throw new ResponseException('response.exception.map must be an array.');
        }

        return new self(
            self::boolean($config, $defaults, 'enable', false),
            $handler,
            $jsonMode,
            $debug,
            self::map($rawMap, $codePolicy)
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
            throw new ResponseException(sprintf('response.exception.%s must be a boolean.', $key));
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
                trigger_error(sprintf(
                    'response.exception.map: skipped invalid exception class key %s.',
                    is_string($class) ? $class : get_debug_type($class)
                ), E_USER_WARNING);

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
