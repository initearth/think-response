<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use BackedEnum;
use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use InvalidArgumentException;

final readonly class ResponseConfig
{
    private const array ALLOWED_KEYS = [
        'http_status', 'enum', 'locale', 'strict_code', 'enum_output',
        'messages', 'default_message', 'exception',
    ];

    /**
     * @param array<string, mixed> $source
     * @param list<class-string<BackedEnum>> $enums
     */
    private function __construct(
        private array $source,
        public HttpStatusPolicy $httpStatusPolicy,
        public CodePolicy $codePolicy,
        public array $enums,
        public string $locale,
        public string $enumOutput,
        public ExceptionConfig $exception,
    ) {
    }

    /** @param array<string, mixed> $config */
    public static function fromArray(array $config = []): self
    {
        foreach ($config as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response config key: %s', $key));
            }
        }

        $defaults = require dirname(__DIR__, 2) . '/config/response.php';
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

        $httpStatusPolicy = match ($httpStatus) {
            'strict'     => HttpStatusPolicy::Strict,
            'always_200' => HttpStatusPolicy::Always200,
            'always_500' => HttpStatusPolicy::Always500,
            default => throw new InvalidArgumentException(
                'response.http_status must be strict, always_200 or always_500.'
            ),
        };

        $strictCode = $source['strict_code'] ?? false;
        if (!is_bool($strictCode)) {
            throw new InvalidArgumentException('response.strict_code must be a boolean.');
        }

        $codePolicy = $strictCode ? CodePolicy::Strict : CodePolicy::Coerce;
        $enums      = self::enums($source['enum'] ?? null);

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
                self::nestedArray($defaults, 'exception')
            )
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->source;
    }

    /** @return array<int|string, mixed> */
    public function messages(): array
    {
        $value = $this->source['messages'] ?? null;

        return is_array($value) ? self::mixedKeyArray($value) : [];
    }

    /** @return array<string, mixed> */
    public function defaultMessages(): array
    {
        return self::nestedArray($this->source, 'default_message');
    }

    /** @return list<class-string<BackedEnum>> */
    private static function enums(mixed $configured): array
    {
        if ($configured === null) {
            return [];
        }

        if (is_array($configured)) {
            if (!array_is_list($configured)) {
                throw new InvalidArgumentException('response.enum must be a list of backed enum classes.');
            }
            $classes = $configured;
        } else {
            $classes = [$configured];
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
     * @param array<mixed, mixed> $values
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
     * @param array<mixed, mixed> $values
     * @return array<int|string, mixed>
     */
    private static function mixedKeyArray(array $values): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private static function nestedArray(array $values, string $key): array
    {
        $value = $values[$key] ?? null;

        return is_array($value) ? self::stringKeyed($value) : [];
    }
}
