<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\value;

use BackedEnum;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\support\ConfigArray;
use InvalidArgumentException;

final readonly class ExceptionMapping
{
    private const array ALLOWED_KEYS = ['code', 'message', 'expose', 'error', 'headers', 'options'];

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $error
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    private function __construct(
        public BackedEnum|int $code,
        public string $message,
        public bool $expose,
        public array|object|bool|int|float|string|null $error,
        public bool $hasError,
        public array $headers,
        public array $options,
    ) {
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
            if ($codePolicy === CodePolicy::STRICT) {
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
            ConfigArray::stringKeys(is_array($config['headers'] ?? null) ? $config['headers'] : []),
            ConfigArray::stringKeys(is_array($config['options'] ?? null) ? $config['options'] : [])
        );
    }
}
