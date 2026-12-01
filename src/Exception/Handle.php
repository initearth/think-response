<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Exception;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use Initearth\ThinkResponse\Support\ConfigValue;
use Initearth\ThinkResponse\Support\RequestNegotiation;
use Initearth\ThinkResponse\Support\ResponseCode;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ExceptionContext;
use LogicException;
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
        'enable'       => true,
        'override'     => false,
        'always'       => false,
        'debug'        => null,
        'debug_detail' => false,
        'map'          => self::DEFAULT_EXCEPTION_MAP,
        'map_merge'    => true,
    ];

    /** @var array<string, mixed>|null */
    private ?array $mergedExceptionConfig = null;

    #[\Override]
    public function render($request, Throwable $e): ThinkResponse
    {
        if ($e instanceof HttpResponseException) {
            $response = $e->getResponse();

            return $response instanceof ThinkResponse ? $response : parent::render($request, $e);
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
        $context = $this->mapException($e);

        $formatter = $this->app->make(FormatterContract::class);
        if (!$formatter instanceof FormatterContract) {
            throw new LogicException('Unable to resolve the response formatter.');
        }

        return $formatter->fail(
            $context->message,
            $context->code->value,
            $context->errors,
            $context->headers,
            $context->options
        );
    }

    protected function mapException(Throwable $e): ExceptionContext
    {
        $debug   = $this->debugEnabled();
        $headers = [];
        $errors  = null;
        $options = [];
        $code    = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        $message = '';
        $expose  = false;
        $hasConfiguredError = false;

        if ($e instanceof ResponsiveException) {
            $code = $e->responseCode();

            if (!ResponseCode::isValid($code) || ResponseCode::status($code) === ResponseStatus::Success) {
                $code    = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
                $message = '';
            } else {
                $message = $e->responseMessage() ?? '';
            }

            $expose = false;
        } elseif ($e instanceof HttpException) {
            $code    = $e->getStatusCode();
            $message = $e->getMessage();
            $expose  = true;
            $headers = self::arrayValue($e->getHeaders());
        } elseif (($matched = $this->matchException($e)) !== null) {
            $code    = self::intValue($matched['code'] ?? null, HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value);
            $message = self::stringValue($matched['message'] ?? null);
            $expose  = self::boolValue($matched['expose'] ?? null);
            $headers = self::arrayValue($matched['headers'] ?? null);
            $options = self::arrayValue($matched['options'] ?? null);

            if (array_key_exists('error', $matched)) {
                $errors             = $matched['error'];
                $hasConfiguredError = true;
            }
        } else {
            $message = $debug ? $e->getMessage() : '';
            $expose  = $debug;
        }

        if ($e instanceof ValidateException && !$hasConfiguredError) {
            $errors = $e->getError();
        }

        if ($expose && $e->getMessage() !== '') {
            $message = $e->getMessage();
        }

        if ($debug && self::boolValue($this->exceptionConfig('debug_detail', false))) {
            $base = match (true) {
                $errors === null, $errors === '', $errors === [] => [],
                is_array($errors) => $errors,
                is_string($errors) => ['message' => $errors],
                default => (array) $errors,
            };

            $errors = array_replace($base, $this->exceptionDetail($e));
        }

        $responseCode = $code instanceof BackedEnum || is_int($code)
            ? $code
            : HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;

        return new ExceptionContext(
            Code::from($responseCode),
            $message,
            $errors,
            $headers,
            $options
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function exceptionDetail(Throwable $e): array
    {
        $trace = [];

        foreach ($e->getTrace() as $frame) {
            $trace[] = [
                'file'     => $frame['file'] ?? null,
                'line'     => $frame['line'] ?? null,
                'class'    => $frame['class'] ?? null,
                'type'     => $frame['type'] ?? null,
                'function' => $frame['function'],
            ];
        }

        return [
            'message'   => $e->getMessage(),
            'exception' => $e::class,
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'trace'     => $trace,
        ];
    }

    /** @return array<string, mixed>|null */
    protected function matchException(Throwable $e): ?array
    {
        foreach (self::arrayValue($this->exceptionConfig('map', [])) as $class => $options) {
            if (is_a($e, $class)) {
                return self::arrayValue($options);
            }
        }

        return null;
    }

    protected function debugEnabled(): bool
    {
        $debug = $this->exceptionConfig('debug', null);

        return $debug === null ? $this->app->isDebug() : self::boolValue($debug);
    }

    protected function exceptionConfig(string $key, mixed $default = null): mixed
    {
        if ($this->mergedExceptionConfig === null) {
            $config = self::arrayValue($this->app->config->get('response.exception', []));
            $merged = self::arrayValue(array_replace_recursive(self::DEFAULT_EXCEPTION_CONFIG, $config));

            if (array_key_exists('map', $config) && !self::boolValue($config['map_merge'] ?? null, true)) {
                $merged['map'] = self::arrayValue($config['map']);
            }

            $this->mergedExceptionConfig = $merged;
        }

        return $this->mergedExceptionConfig[$key] ?? $default;
    }

    private static function intValue(mixed $value, int $default): int
    {
        return is_int($value) ? $value : $default;
    }

    private static function stringValue(mixed $value, string $default = ''): string
    {
        return is_string($value) ? $value : $default;
    }

    private static function boolValue(mixed $value, bool $default = false): bool
    {
        return ConfigValue::bool($value, $default);
    }

    /** @return array<string, mixed> */
    private static function arrayValue(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
