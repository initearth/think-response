<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Http\JsonResponse;

final readonly class Response
{
    public function __construct(protected Formatter $formatter)
    {
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): JsonResponse
    {
        return $this->formatter->success($data, $message, $code, $headers, $options);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(string $message = '', BackedEnum|int $code = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value, mixed $errors = null, array $headers = [], array $options = []): JsonResponse
    {
        return $this->formatter->fail($message, $code, $errors, $headers, $options);
    }
}
