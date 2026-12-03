<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\HttpStatusPolicy;
use InvalidArgumentException;

final class ResponseConfig
{
    private const array ALLOWED_KEYS = [
        'http_status', 'enum', 'locale', 'strict_code', 'enum_output',
        'messages', 'default_message', 'exception',
    ];

    /** @var array<string, mixed> */
    public private(set) array $source;

    public private(set) HttpStatusPolicy $httpStatusPolicy;

    public private(set) CodePolicy $codePolicy;

    /** @var list<class-string<BackedEnum>> */
    public private(set) array $enums;

    public private(set) string $locale;

    public private(set) string $enumOutput;

    public private(set) ExceptionConfig $exception;

    /** @var array<int|string, mixed> */
    public array $messages {
        get => self::map(is_array($this->source['messages'] ?? null) ? $this->source['messages'] : []);
    }

    /** @var array<string, mixed> */
    public array $defaultMessages {
        get => self::stringKeyed(is_array($this->source['default_message'] ?? null) ? $this->source['default_message'] : []);
    }

    /**
     * @param array<string, mixed>           $source
     * @param list<class-string<BackedEnum>>                    $enums
     */
    private function __construct(
        array $source,
        HttpStatusPolicy $httpStatusPolicy,
        CodePolicy $codePolicy,
        array $enums,
        string $locale,
        string $enumOutput,
        ExceptionConfig $exception
    ) {
        $this->source           = $source;
        $this->httpStatusPolicy = $httpStatusPolicy;
        $this->codePolicy       = $codePolicy;
        $this->enums            = $enums;
        $this->locale           = $locale;
        $this->enumOutput       = $enumOutput;
        $this->exception        = $exception;
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config = []): self
    {
        foreach ($config as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response config key: %s', $key));
            }
        }

        $defaults = require dirname(__DIR__) . '/config/think_response.php';
        $defaults = is_array($defaults) ? self::stringKeyed($defaults) : [];

        $rawException = $config['exception'] ?? null;
        if ($rawException !== null && !is_array($rawException)) {
            throw new InvalidArgumentException('response.exception must be an array.');
        }

        $exceptionConfig = is_array($rawException) ? self::stringKeyed($rawException) : [];

        $mergeable = $config;
        unset($mergeable['exception']);
        $source = self::stringKeyed(array_replace_recursive($defaults, $mergeable));
        $source['exception'] = $exceptionConfig;

        $httpStatus = $source['http_status'] ?? 'strict';
        if (!is_string($httpStatus)) {
            throw new InvalidArgumentException('response.http_status must be a string.');
        }

        $httpStatusPolicy = HttpStatusPolicy::fromValue($httpStatus);

        $strictCode = $source['strict_code'] ?? false;
        if (!is_bool($strictCode)) {
            throw new InvalidArgumentException('response.strict_code must be a boolean.');
        }

        $codePolicy = CodePolicy::fromStrict($strictCode);
        $enumConfig = $source['enum'] ?? null;
        if (!is_array($enumConfig) && !is_string($enumConfig) && $enumConfig !== null) {
            throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
        }
        $enums = self::enums($enumConfig);

        $configuredLocale = $source['locale'] ?? '';
        if (!is_string($configuredLocale) || trim($configuredLocale) === '') {
            throw new InvalidArgumentException('response.locale must be a non-empty string.');
        }
        $locale = trim($configuredLocale);

        $enumOutput = $source['enum_output'] ?? 'value';
        if (!is_string($enumOutput) || !in_array($enumOutput, ['value', 'description', 'label_value'], true)) {
            throw new InvalidArgumentException('response.enum_output must be value, description or label_value.');
        }

        return new self(
            $source,
            $httpStatusPolicy,
            $codePolicy,
            $enums,
            $locale,
            $enumOutput,
            ExceptionConfig::fromArray(
                $exceptionConfig,
                $codePolicy,
                self::stringKeyed(is_array($defaults['exception'] ?? null) ? $defaults['exception'] : [])
            )
        );
    }

    /**
     * Kept as a read-only compatibility accessor; prefer the {@see $source} property.
     *
     * @return array<string, mixed>
     */
    #[\Deprecated('Read $config->source instead.')]
    public function toArray(): array
    {
        return $this->source;
    }

    /**
     * @param array<array-key, mixed>|string|null $configured
     * @return list<class-string<BackedEnum>>
     */
    private static function enums(array|string|null $configured): array
    {
        if ($configured === null) {
            return [];
        }

        $classes = is_array($configured) && array_is_list($configured)
            ? $configured
            : (is_array($configured) ? [] : [$configured]);

        if (is_array($configured) && !array_is_list($configured)) {
            throw new InvalidArgumentException('response.enum must be a list of backed enum classes.');
        }

        foreach ($classes as $class) {
            if (!is_string($class) || !enum_exists($class) || !is_subclass_of($class, BackedEnum::class)) {
                throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
            }
        }

        /** @var list<class-string<BackedEnum>> $classes */
        return $classes;
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<string, mixed>
     */
    private static function stringKeyed(array $values): array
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
     * @param array<array-key, mixed> $values
     * @return array<int|string, mixed>
     */
    private static function map(array $values): array
    {
        return $values;
    }
}
