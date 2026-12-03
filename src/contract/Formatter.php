<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\contract;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;

interface Formatter
{
    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(
        array|object|bool|int|float|string|null $data = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse;

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function error(
        string $message = '',
        BackedEnum|int $code = 400,
        array|object|bool|int|float|string|null $errors = null,
        array $headers = [],
        array $options = []
    ): JsonResponse;

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(
        string $message = '',
        BackedEnum|int $code = 500,
        array|object|bool|int|float|string|null $errors = null,
        array $headers = [],
        array $options = []
    ): JsonResponse;
}
