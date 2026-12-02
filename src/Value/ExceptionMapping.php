<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use BackedEnum;
use Initearth\ThinkResponse\Enums\CodePolicy;
use InvalidArgumentException;

final readonly class ExceptionMapping
{
    private const array ALLOWED_KEYS = ['code', 'message', 'expose', 'error', 'headers', 'options'];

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
        foreach ($values as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response.exception.map key: %s', $key));
            }
        }

        $code   = $values['code'] ?? 500;

        if (!$code instanceof BackedEnum && !is_int($code)) {
            if ($codePolicy === CodePolicy::Strict) {
                throw new InvalidArgumentException('response.exception.map code must be a backed enum or an integer.');
            }

            $code = 500;
        }

        $message = $values['message'] ?? '';
        if (!is_string($message)) {
            throw new InvalidArgumentException('response.exception.map message must be a string.');
        }

        $expose = $values['expose'] ?? false;
        if (!is_bool($expose)) {
            throw new InvalidArgumentException('response.exception.map expose must be a boolean.');
        }

        return new self(
            $code,
            $message,
            $expose,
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
