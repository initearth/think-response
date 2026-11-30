<?php

declare(strict_types=1);

use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Response;
use think\Container;
use think\Response as ThinkResponse;

if (!function_exists('json_success')) {
    function json_success(mixed $data = null, string $message = '', \BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): ThinkResponse
    {
        /** @var Response $response */
        $response = Container::getInstance()->make(Response::class);

        return $response->success($data, $message, $code, $headers, $options);
    }
}

if (!function_exists('json_fail')) {
    function json_fail(string $message = '', \BackedEnum|int $code = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        /** @var Response $response */
        $response = Container::getInstance()->make(Response::class);

        return $response->fail($message, $code, $errors, $headers, $options);
    }
}
