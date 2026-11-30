<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Contracts\JumpRenderer;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use Initearth\ThinkResponse\Support\ResponseCode;
use InvalidArgumentException;
use think\Container;
use think\exception\HttpResponseException;
use think\Response as ThinkResponse;

final readonly class Response
{
    public function __construct(
        protected Formatter $formatter,
        protected ?JumpRenderer $jumpRenderer = null
    ) {
    }

    public function json(mixed $data = null, BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): ThinkResponse
    {
        return ThinkResponse::create($data, 'json', ResponseCode::httpStatus($code))
            ->header($headers)
            ->options($options);
    }

    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->formatter->success($data, $message, $code, $headers, $options);
    }

    public function ok(string $message = '', BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->success([], $message, $code, $headers, $options);
    }

    public function localize(BackedEnum|int $code = HttpStatusCode::HTTP_OK->value, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->ok('', $code, $headers, $options);
    }

    public function created(mixed $data = null, string $message = '', string $location = '', array $headers = [], array $options = []): ThinkResponse
    {
        return $this->success($data, $message, HttpStatusCode::HTTP_CREATED->value, $this->locationHeader($location, $headers), $options);
    }

    public function accepted(mixed $data = null, string $message = '', string $location = '', array $headers = [], array $options = []): ThinkResponse
    {
        return $this->success($data, $message, HttpStatusCode::HTTP_ACCEPTED->value, $this->locationHeader($location, $headers), $options);
    }

    // 204 响应不包含正文；$message 仅为保持调用签名兼容而保留。
    public function noContent(string $message = '', array $headers = [], array $options = []): ThinkResponse
    {
        return $this->success([], $message, HttpStatusCode::HTTP_NO_CONTENT->value, $headers, $options);
    }

    public function fail(string $message = '', BackedEnum|int $code = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->formatter->fail($message, $code, $errors, $headers, $options);
    }

    public function errorBadRequest(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_BAD_REQUEST->value, $errors, $headers, $options);
    }

    public function errorUnauthorized(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_UNAUTHORIZED->value, $errors, $headers, $options);
    }

    public function errorForbidden(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_FORBIDDEN->value, $errors, $headers, $options);
    }

    public function errorNotFound(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_NOT_FOUND->value, $errors, $headers, $options);
    }

    public function errorMethodNotAllowed(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_METHOD_NOT_ALLOWED->value, $errors, $headers, $options);
    }

    public function errorInternal(string $message = '', mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->fail($message, HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value, $errors, $headers, $options);
    }

    public function html(array $config = []): never
    {
        $allowed = ['message', 'data', 'code', 'errors', 'url', 'back', 'wait', 'headers', 'options'];
        $unknown = array_diff(array_keys($config), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf('Unknown html option(s): %s.', implode(', ', $unknown)));
        }

        $message = $config['message'] ?? '';
        $data    = $config['data'] ?? null;
        $code    = $config['code'] ?? HttpStatusCode::HTTP_OK->value;
        $errors  = $config['errors'] ?? null;
        $url     = $config['url'] ?? null;
        $back    = $config['back'] ?? null;
        $wait    = $config['wait'] ?? 3;
        $headers = $config['headers'] ?? [];
        $options = $config['options'] ?? [];

        if (!is_string($message)) {
            throw new InvalidArgumentException('html.message must be a string.');
        }

        if (!$code instanceof BackedEnum && !is_int($code)) {
            throw new InvalidArgumentException('html.code must be a BackedEnum or int.');
        }

        if ($url !== null && !is_string($url)) {
            throw new InvalidArgumentException('html.url must be a string or null.');
        }

        if ($back !== null && !is_bool($back)) {
            throw new InvalidArgumentException('html.back must be a bool or null.');
        }

        if (!is_int($wait)) {
            throw new InvalidArgumentException('html.wait must be an int.');
        }

        if (!is_array($headers) || !is_array($options)) {
            throw new InvalidArgumentException('html.headers and html.options must be arrays.');
        }

        $status   = ResponseCode::status($code);
        $failed   = $status !== ResponseStatus::Success;
        $renderer = $this->jumpRenderer();

        if (!$renderer->isHtml()) {
            $response = $failed
                ? $this->formatter->fail($message, $code, $errors, $headers, $options)
                : $this->formatter->success($data, $message, $code, $headers, $options);

            throw new HttpResponseException($response);
        }

        $payload           = $this->formatter->format($data, $message, $code, $errors, $failed);
        $payload['status'] = $status->value;

        throw new HttpResponseException(
            $renderer->render($payload, $url, $back, $wait, $headers)
        );
    }

    public function redirect(string $url, int $code = 302, array $with = [], bool $safe = true): never
    {
        throw new HttpResponseException(
            $this->jumpRenderer()->redirect($url, $code, $with, $safe)
        );
    }

    protected function jumpRenderer(): JumpRenderer
    {
        return $this->jumpRenderer ?? Container::getInstance()->make(JumpRenderer::class);
    }

    protected function locationHeader(string $location, array $headers): array
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, 'Location') === 0) {
                return $headers;
            }
        }

        if ($location !== '') {
            if (preg_match('/[\r\n]/', $location) === 1) {
                throw new InvalidArgumentException('Location header must not contain CR or LF.');
            }

            $headers['Location'] = $location;
        }

        return $headers;
    }
}
