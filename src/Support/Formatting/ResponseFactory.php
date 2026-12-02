<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;
use LogicException;
use think\App;

final readonly class ResponseFactory
{
    public function __construct(
        private App $app,
        private ResponseConfig $config
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function create(array $payload, Code $code, array $headers, array $options): JsonResponse
    {
        $response = $this->app->invokeClass(JsonResponse::class, [
            'payload' => $payload,
            'code'    => $code->httpStatusFor($this->config->httpStatusPolicy),
        ]);

        if (!$response instanceof JsonResponse) {
            throw new LogicException('Unable to create think-response JSON response.');
        }

        return $response->header($headers)->options($options);
    }
}
