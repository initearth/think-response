<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\exception;

use BackedEnum;
use Initearth\ThinkEnums\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\contract\ResponsiveException;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\RequestNegotiation;
use Initearth\ThinkResponse\support\ResponseCode;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ExceptionContext;
use Initearth\ThinkResponse\value\ExceptionMapping;
use Initearth\ThinkResponse\value\ResponseConfig;
use InvalidArgumentException;
use think\App;
use think\exception\Handle as BaseHandle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Request;
use think\Response as ThinkResponse;
use Throwable;

class Handle extends BaseHandle
{
    public function __construct(
        App $app,
        private readonly ResponseConfig $config,
        private readonly FormatterContract $formatter
    ) {
        parent::__construct($app);
    }

    /**
     * @param Request $request
     */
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
        return $this->config->exception->always || RequestNegotiation::wantsJson($request);
    }

    protected function renderJson(Throwable $e): ThinkResponse
    {
        $context = $this->mapException($e);

        if ($context->code->status === ResponseStatus::Error) {
            return $this->formatter->error(
                $context->message,
                $context->code->value,
                $context->errors,
                $context->headers,
                $context->options
            );
        }

        return $this->formatter->fail(
            $context->message,
            $context->code->value,
            $context->errors,
            $context->headers,
            $context->options
        );
    }

    protected function mapException(Throwable $e): ExceptionContext
    {
        $debug              = $this->debugEnabled();
        $headers            = [];
        $errors             = null;
        $options            = [];
        $code               = HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
        $message            = '';
        $expose             = false;
        $hasConfiguredError = false;

        if ($e instanceof ResponsiveException) {
            $code   = $e->responseCode();
            $expose = false;

            if ($this->isFailureCode($code)) {
                $message = $e->responseMessage() ?? '';
            }
        } elseif ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $code       = is_int($statusCode) ? $statusCode : HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value;
            $message    = $e->getMessage();
            $expose     = true;
            $rawHeaders = $e->getHeaders();
            $headers    = is_array($rawHeaders) ? self::arrayValue($rawHeaders) : [];
        } elseif (($matched = $this->matchException($e)) !== null) {
            $code    = $matched->code;
            $message = $matched->message;
            $expose  = $matched->expose;
            $headers = $matched->headers;
            $options = $matched->options;

            if ($matched->hasError) {
                $errors             = $matched->error;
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

        if ($debug && $this->config->exception->debugDetail) {
            $base = match (true) {
                $errors === null, $errors === '', $errors === [] => [],
                is_array($errors) => $errors,
                is_string($errors) => ['message' => $errors],
                is_object($errors) => get_object_vars($errors),
                default => [],
            };

            $errors = array_replace($base, $this->exceptionDetail($e));
        }

        return new ExceptionContext(
            $this->resolveExceptionCode($code),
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

    protected function matchException(Throwable $e): ?ExceptionMapping
    {
        /** @var list<array{mapping: ExceptionMapping, distance: int, interface: bool, order: int}> $matches */
        $matches = [];

        foreach ($this->config->exception->map as $class => $mapping) {
            if (!is_a($e, $class)) {
                continue;
            }

            $matches[] = [
                'mapping'   => $mapping,
                'distance'  => self::inheritanceDistance($e, $class),
                'interface' => interface_exists($class),
                'order'     => count($matches),
            ];
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, static function (array $left, array $right): int {
            $distance = $left['distance'] <=> $right['distance'];
            if ($distance !== 0) {
                return $distance;
            }

            $interface = $left['interface'] <=> $right['interface'];
            if ($interface !== 0) {
                return $interface;
            }

            return $left['order'] <=> $right['order'];
        });

        return $matches[0]['mapping'];
    }

    protected function debugEnabled(): bool
    {
        return $this->config->exception->debug ?? $this->app->isDebug();
    }

    private function isFailureCode(BackedEnum|int $code): bool
    {
        return ResponseCode::isValid(ResponseCode::value($code))
            && ResponseCode::status($code) !== ResponseStatus::Success;
    }

    private function resolveExceptionCode(BackedEnum|int $code): Code
    {
        $resolved = Code::from($code, $this->config->codePolicy);

        if (!$resolved->isSuccess()) {
            return $resolved;
        }

        if ($this->config->codePolicy === CodePolicy::Strict) {
            throw new InvalidArgumentException(sprintf(
                'Exception response code must not be a success code, got %d.',
                $resolved->value
            ));
        }

        return Code::from(HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value, $this->config->codePolicy);
    }

    private static function inheritanceDistance(Throwable $e, string $target): int
    {
        /** @var list<array{string, int}> $queue */
        $queue = [[$e::class, 0]];
        $seen  = [];

        while ($queue !== []) {
            /** @var array{string, int} $current */
            $current = array_shift($queue);
            [$class, $distance] = $current;

            if ($class === $target) {
                return $distance;
            }

            if (isset($seen[$class])) {
                continue;
            }
            $seen[$class] = true;

            $parents = class_parents($class);
            $parents = is_array($parents) ? array_values($parents) : [];

            $interfaces = class_implements($class);
            $interfaces = is_array($interfaces) ? array_values($interfaces) : [];

            foreach ([...$parents, ...$interfaces] as $parent) {
                if (!isset($seen[$parent])) {
                    $queue[] = [$parent, $distance + 1];
                }
            }
        }

        return PHP_INT_MAX;
    }

    /**
     * @param array<array-key, mixed> $value
     * @return array<string, mixed>
     */
    private static function arrayValue(array $value): array
    {
        $result = [];
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
