<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use BackedEnum;
use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Support\ConfigValue;
use InvalidArgumentException;

final readonly class ResponseConfig
{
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
        $defaults = require dirname(__DIR__, 2) . '/config/response.php';
        $source   = self::stringKeyed(array_replace_recursive(is_array($defaults) ? $defaults : [], $config));

        $errorCode = $source['error_code'] ?? false;
        if (is_string($errorCode) && strtolower(trim($errorCode)) === 'false') {
            $errorCode = false;
        }

        $errorCodeValue   = $errorCode === false ? 0 : ConfigValue::int($errorCode);
        $httpStatusPolicy = match ($errorCodeValue) {
            0   => HttpStatusPolicy::Strict,
            200 => HttpStatusPolicy::Always200,
            500 => HttpStatusPolicy::Always500,
            default => throw new InvalidArgumentException('response.error_code must be false, 200 or 500.'),
        };

        $codePolicy = ConfigValue::bool($source['strict_code'] ?? false)
            ? CodePolicy::Strict
            : CodePolicy::Coerce;

        $enums = self::enums($source['enum'] ?? null);

        $configuredLocale = $source['locale'] ?? '';
        $locale = is_string($configuredLocale) ? trim($configuredLocale) : '';
        if ($locale === '') {
            throw new InvalidArgumentException('response.locale must not be empty.');
        }

        $enumOutput = $source['enum_output'] ?? 'value';
        if (!is_string($enumOutput) || !in_array($enumOutput, ['value', 'description', 'label_value'], true)) {
            throw new InvalidArgumentException('response.enum_output must be value, description or label_value.');
        }

        self::validateFields(self::nestedArray($source, 'fields'));

        $configuredException = array_key_exists('exception', $config) && is_array($config['exception'])
            ? self::stringKeyed($config['exception'])
            : null;

        return new self(
            $source,
            $httpStatusPolicy,
            $codePolicy,
            $enums,
            $locale,
            $enumOutput,
            ExceptionConfig::fromArray(
                self::nestedArray($source, 'exception'),
                $codePolicy,
                $configuredException
            )
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->source;
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        return self::nestedArray($this->source, 'fields');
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
        $classes = is_array($configured)
            ? array_values($configured)
            : ($configured === null || $configured === '' ? [] : [$configured]);

        foreach ($classes as $class) {
            if (!is_string($class) || !enum_exists($class) || !is_subclass_of($class, BackedEnum::class)) {
                throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
            }
        }

        /** @var list<class-string<BackedEnum>> $classes */
        return $classes;
    }

    /** @param array<string, mixed> $fields */
    private static function validateFields(array $fields): void
    {
        $aliases = [];

        foreach ($fields as $field => $options) {
            $options = is_array($options) ? $options : ['show' => ConfigValue::bool($options)];
            if (!ConfigValue::bool($options['show'] ?? true)) {
                continue;
            }

            $alias = self::stringValue($options['alias'] ?? null, $field);
            if (isset($aliases[$alias])) {
                throw new InvalidArgumentException(sprintf('Duplicate response field alias: %s', $alias));
            }

            $aliases[$alias] = $field;
        }

        foreach ($fields as $field => $options) {
            if (!str_contains($field, '.')) {
                continue;
            }

            $root = strstr($field, '.', true);
            if (!is_string($root) || !isset($fields[$root])) {
                continue;
            }

            $rootOptions = is_array($fields[$root]) ? $fields[$root] : ['show' => ConfigValue::bool($fields[$root])];
            $rootAlias   = self::stringValue($rootOptions['alias'] ?? null, $root);
            if ($rootAlias !== $root) {
                throw new InvalidArgumentException(sprintf(
                    'Nested field %s must be rewritten with alias %s.',
                    $field,
                    $rootAlias
                ));
            }
        }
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

    private static function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? $value : $default;
    }
}
