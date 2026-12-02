<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use BackedEnum;
use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Support\ConfigValue;
use InvalidArgumentException;

final readonly class ExceptionMapping
{
    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function __construct(
        public BackedEnum|int $code,
        public string $message = '',
        public bool $expose = false,
        public mixed $error = null,
        public bool $hasError = false,
        public array $headers = [],
        public array $options = [],
    ) {
    }

    /** @param mixed $config */
    public static function fromArray(mixed $config, CodePolicy $codePolicy): self
    {
        $values = is_array($config) ? self::stringKeyed($config) : [];
        $code   = $values['code'] ?? 500;

        if (!$code instanceof BackedEnum && !is_int($code)) {
            if ($codePolicy === CodePolicy::Strict) {
                throw new InvalidArgumentException('response.exception.map code must be a backed enum or an integer.');
            }

            $code = 500;
        }

        return new self(
            $code,
            is_string($values['message'] ?? null) ? $values['message'] : '',
            ConfigValue::bool($values['expose'] ?? null),
            $values['error'] ?? null,
            array_key_exists('error', $values),
            self::stringKeyed($values['headers'] ?? null),
            self::stringKeyed($values['options'] ?? null),
        );
    }

    /**
     * @param mixed $values
     * @return array<string, mixed>
     */
    private static function stringKeyed(mixed $values): array
    {
        if (!is_array($values)) {
            return [];
        }

        $result = [];
        foreach ($values as $key => $value) {
            if (is_string($key)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
