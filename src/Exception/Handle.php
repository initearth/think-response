<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Exception;

use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Support\RequestNegotiation;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle as BaseHandle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Request;
use think\Response as ThinkResponse;
use Throwable;

class Handle extends BaseHandle
{
    private const array DEFAULT_EXCEPTION_MAP = [
        ValidateException::class         => [
            'code'    => 422,
            'message' => '验证失败',
            'expose'  => true,
        ],
        ModelNotFoundException::class    => [
            'code'    => 404,
            'message' => '数据不存在',
            'expose'  => false,
        ],
        DataNotFoundException::class     => [
            'code'    => 404,
            'message' => '数据不存在',
            'expose'  => false,
        ],
    ];

    private const array DEFAULT_EXCEPTION_CONFIG = [
        'enable'   => true,
        'override' => false,
        'always'   => false,
        'debug'    => null,
        'map'      => self::DEFAULT_EXCEPTION_MAP,
    ];

    private ?array $mergedExceptionConfig = null;

    #[\Override]
    public function render($request, Throwable $e): ThinkResponse
    {
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        if (!$this->shouldReturnJson($request)) {
            return parent::render($request, $e);
        }

        return $this->renderJson($e);
    }

    protected function shouldReturnJson(Request $request): bool
    {
        if ((bool) $this->exceptionConfig('always', false)) {
            return true;
        }

        return RequestNegotiation::wantsJson($request);
    }

    protected function renderJson(Throwable $e): ThinkResponse
    {
        [$code, $message, $errors, $headers, $options] = $this->mapException($e);

        return $this->app->make(Response::class)->fail($message, $code, $errors, $headers, $options);
    }

    protected function mapException(Throwable $e): array
    {
        $debug   = $this->debugEnabled();
        $headers = [];
        $errors  = null;
        $options = [];
        $code    = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        $message = '';
        $expose  = false;

        if ($e instanceof ResponsiveException) {
            $code    = $e->responseCode();
            $message = $e->responseMessage() ?? '';
            $expose  = false;
        } elseif ($e instanceof HttpException) {
            $code    = $e->getStatusCode();
            $message = $e->getMessage();
            $expose  = true;
            $headers = $e->getHeaders();
        } elseif (($matched = $this->matchException($e)) !== null) {
            $code    = (int) ($matched['code'] ?? HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value);
            $message = (string) ($matched['message'] ?? '');
            $expose  = (bool) ($matched['expose'] ?? false);
            $headers = (array) ($matched['headers'] ?? []);
            $options = (array) ($matched['options'] ?? []);

            if (array_key_exists('error', $matched)) {
                $errors = $matched['error'];
            }
        } else {
            $message = $debug ? $e->getMessage() : '';
            $expose  = $debug;
        }

        if ($e instanceof ValidateException) {
            $errors = $e->getError();
        }

        if ($expose && $e->getMessage() !== '') {
            $message = $e->getMessage();
        }

        return [$code, $message, $errors, $headers, $options];
    }

    protected function matchException(Throwable $e): ?array
    {
        foreach ((array) $this->exceptionConfig('map', []) as $class => $options) {
            if (is_string($class) && is_a($e, $class)) {
                return (array) $options;
            }
        }

        return null;
    }

    protected function debugEnabled(): bool
    {
        $debug = $this->exceptionConfig('debug', null);

        return $debug === null ? $this->app->isDebug() : (bool) $debug;
    }

    protected function exceptionConfig(string $key, mixed $default = null): mixed
    {
        if ($this->mergedExceptionConfig === null) {
            $config = (array) $this->app->config->get('response.exception', []);

            $this->mergedExceptionConfig = array_replace_recursive(
                self::DEFAULT_EXCEPTION_CONFIG,
                $config
            );
        }

        return $this->mergedExceptionConfig[$key] ?? $default;
    }
}
