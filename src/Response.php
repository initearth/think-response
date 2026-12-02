<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use BackedEnum;
use Initearth\ThinkEnum\Support\Enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Http\JsonResponse;

final class Response
{
    public function __construct(public private(set) Formatter $formatter)
    {
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(
        array|object|bool|int|float|string|null $data = null,
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::HTTP_OK->value,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->formatter->success($data, $message, $code, $headers, $options);
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(
        string $message = '',
        BackedEnum|int $code = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value,
        array|object|bool|int|float|string|null $errors = null,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->formatter->fail($message, $code, $errors, $headers, $options);
    }
}
