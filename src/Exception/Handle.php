<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Exception;

use BackedEnum;
use Initearth\ThinkEnum\Support\Enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Contracts\ResponsiveException;
use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use Initearth\ThinkResponse\Support\RequestNegotiation;
use Initearth\ThinkResponse\Support\ResponseCode;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ExceptionContext;
use Initearth\ThinkResponse\Value\ExceptionMapping;
use Initearth\ThinkResponse\Value\ResponseConfig;
use InvalidArgumentException;
use LogicException;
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
    public function __construct(App $app, private readonly ResponseConfig $config)
    {
        parent::__construct($app);
    }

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
        if ($this->config->exception->always) {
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
            $message = $e->getMessage();
            $expose  = true;
            $headers = self::arrayValue($e->getHeaders());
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
                default => (array) $errors,
            };

            $errors = array_replace($base, $this->exceptionDetail($e));
        }

        /** @var BackedEnum|int $code */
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
