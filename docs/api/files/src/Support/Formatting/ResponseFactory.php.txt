<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;

final readonly class ResponseFactory
{
    public function __construct(private ResponseConfig $config)
    {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function create(array $payload, Code $code, array $headers, array $options): JsonResponse
    {
        return JsonResponse::make($payload, $code->httpStatus($this->config->httpStatusPolicy))
            ->header($headers)
            ->options($options);
    }
}
