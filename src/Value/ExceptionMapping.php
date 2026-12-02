<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Value;

use BackedEnum;
use Initearth\ThinkResponse\Enums\CodePolicy;
use InvalidArgumentException;

final class ExceptionMapping
{
    private const array ALLOWED_KEYS = ['code', 'message', 'expose', 'error', 'headers', 'options'];

    public private(set) BackedEnum|int $code;

    public private(set) string $message;

    public private(set) bool $expose;

    /** @var array<array-key, mixed>|object|bool|int|float|string|null */
    public private(set) array|object|bool|int|float|string|null $error;

    public private(set) bool $hasError;

    /**
     * @var array<string, mixed>
     */
    public private(set) array $headers {
        set {
            $this->headers = self::stringKeyed($value);
        }
    }

    /**
     * @var array<string, mixed>
     */
    public private(set) array $options {
        set {
            $this->options = self::stringKeyed($value);
        }
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $error
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function __construct(
        BackedEnum|int $code,
        string $message = '',
        bool $expose = false,
        array|object|bool|int|float|string|null $error = null,
        bool $hasError = false,
        array $headers = [],
        array $options = []
    ) {
        $this->code     = $code;
        $this->message  = $message;
        $this->expose   = $expose;
        $this->error    = $error;
        $this->hasError = $hasError;
        $this->headers  = $headers;
        $this->options  = $options;
    }

    /**
     * @param array<array-key, mixed> $config
     */
    public static function fromArray(array $config, CodePolicy $codePolicy): self
    {
        foreach ($config as $key => $_) {
            if (!in_array($key, self::ALLOWED_KEYS, true)) {
                throw new InvalidArgumentException(sprintf('Unknown response.exception.map key: %s', $key));
            }
        }

        $code = $config['code'] ?? 500;
        if (!$code instanceof BackedEnum && !is_int($code)) {
            if ($codePolicy === CodePolicy::Strict) {
                throw new InvalidArgumentException('response.exception.map code must be a backed enum or an integer.');
            }

            $code = 500;
        }

        $message = $config['message'] ?? '';
        if (!is_string($message)) {
            throw new InvalidArgumentException('response.exception.map message must be a string.');
        }

        $expose = $config['expose'] ?? false;
        if (!is_bool($expose)) {
            throw new InvalidArgumentException('response.exception.map expose must be a boolean.');
        }

        $error = $config['error'] ?? null;
        if (!is_array($error) && !is_object($error) && !is_scalar($error) && $error !== null) {
            throw new InvalidArgumentException('response.exception.map error must be an array, object, scalar or null.');
        }

        return new self(
            $code,
            $message,
            $expose,
            $error,
            array_key_exists('error', $config),
            self::value(is_array($config['headers'] ?? null) ? $config['headers'] : []),
            self::value(is_array($config['options'] ?? null) ? $config['options'] : [])
        );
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
     * @param array<array-key, mixed> $value
     * @return array<string, mixed>
     */
    private static function value(array $value): array
    {
        return self::stringKeyed($value);
    }
}
