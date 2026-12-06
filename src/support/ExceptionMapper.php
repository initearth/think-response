<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\ResponsiveException;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ExceptionContext;
use Initearth\ThinkResponse\value\ExceptionMapping;
use think\exception\HttpException;
use think\exception\ValidateException;
use Throwable;

/**
 * 把异常解析为统一的异常上下文。继承距离按异常类缓存，缓存只追加，适用于常驻内存。
 */
final class ExceptionMapper
{
    /** @var array<class-string<Throwable>, ExceptionMapping> */
    private readonly array $map;

    /** @var array<string, array<string, int>> */
    private array $distanceCache = [];

    /** @var array<class-string<Throwable>, bool> */
    private readonly array $interfaceFlags;

    /**
     * @param array<class-string<Throwable>, ExceptionMapping> $map
     */
    public function __construct(
        array $map,
        private readonly CodePolicy $codePolicy
    ) {
        $this->map = $map;
        $flags = [];
        foreach (array_keys($map) as $class) {
            $flags[$class] = interface_exists($class);
        }
        $this->interfaceFlags = $flags;
    }

    public function map(Throwable $e, bool $debug): ExceptionContext
    {
        $headers = [];
        $options = [];
        $errors = null;
        $code = HttpStatusCode::INTERNAL_SERVER_ERROR->value;
        $message = '';

        if ($e instanceof ResponsiveException) {
            $code = $e->responseCode();
            if ($this->isFailureCode($code)) {
                $message = $e->responseMessage() ?? '';
            }
        } elseif ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $code = is_int($statusCode) ? $statusCode : HttpStatusCode::INTERNAL_SERVER_ERROR->value;
            if ($debug) {
                $message = $e->getMessage();
            }
            $rawHeaders = $e->getHeaders();
            $headers = is_array($rawHeaders) ? ConfigArray::stringKeys($rawHeaders) : [];
        } elseif (($matched = $this->matchException($e)) !== null) {
            $code = $matched->code;
            $message = $matched->message;
            if ($matched->expose && $e->getMessage() !== '') {
                $message = $e->getMessage();
            }
            $headers = $matched->headers;
            $options = $matched->options;
            if ($matched->hasError) {
                $errors = $matched->error;
            }
        } elseif ($debug) {
            $message = $e->getMessage();
        }

        if ($e instanceof ValidateException && $errors === null) {
            $errors = $e->getError();
        }

        return new ExceptionContext(
            $this->resolveCode($code),
            $message,
            $errors,
            $headers,
            $options
        );
    }

    private function matchException(Throwable $e): ?ExceptionMapping
    {
        $distances = $this->distances($e::class);
        $matches = [];

        foreach ($this->map as $class => $mapping) {
            $distance = $distances[$class] ?? PHP_INT_MAX;
            if ($distance === PHP_INT_MAX) {
                continue;
            }

            $matches[] = [
                'mapping' => $mapping,
                'distance' => $distance,
                'interface' => ($this->interfaceFlags[$class] ?? false) ? 1 : 0,
                'order' => count($matches),
            ];
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, static function (array $left, array $right): int {
            return [$left['distance'], $left['interface'], $left['order']]
                <=> [$right['distance'], $right['interface'], $right['order']];
        });

        return $matches[0]['mapping'];
    }

    /**
     * @return array<string, int>
     */
    private function distances(string $class): array
    {
        if (isset($this->distanceCache[$class])) {
            return $this->distanceCache[$class];
        }

        /** @var array<string, int> $result */
        $result = [];
        /** @var list<array{string, int}> $queue */
        $queue = [[$class, 0]];
        /** @var array<string, true> $seen */
        $seen = [];

        while ($queue !== []) {
            [$current, $distance] = array_shift($queue);
            if (!isset($result[$current]) || $distance < $result[$current]) {
                $result[$current] = $distance;
            }
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;

            $parents = class_parents($current);
            $parents = is_array($parents) ? array_values($parents) : [];
            $interfaces = class_implements($current);
            $interfaces = is_array($interfaces) ? array_values($interfaces) : [];

            foreach ([...$parents, ...$interfaces] as $parent) {
                if (!isset($seen[$parent])) {
                    $queue[] = [$parent, $distance + 1];
                }
            }
        }

        return $this->distanceCache[$class] = $result;
    }

    private function isFailureCode(int|\BackedEnum $code): bool
    {
        return Code::isValid(Code::value($code))
            && Code::status($code) !== ResponseStatus::SUCCESS;
    }

    private function resolveCode(int|\BackedEnum $code): Code
    {
        $resolved = Code::parse($code, $this->codePolicy);

        if (!$resolved->isSuccess()) {
            return $resolved;
        }

        if ($this->codePolicy === CodePolicy::STRICT) {
            throw new ResponseException(sprintf(
                'Exception response code must not be a success code, got %d.',
                $resolved->value
            ));
        }

        return Code::parse(HttpStatusCode::INTERNAL_SERVER_ERROR->value, $this->codePolicy);
    }
}
