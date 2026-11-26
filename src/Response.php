<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter;
use InvalidArgumentException;
use think\Response as ThinkResponse;

final readonly class Response
{
    public function __construct(protected Formatter $formatter)
    {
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
