<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\ResponsiveException;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseIntent;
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
        $errorsResolved = false;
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
            if ($matched->error->present) {
                $errors = $matched->error->value;
                $errorsResolved = true;
            }
        } elseif ($debug) {
            $message = $e->getMessage();
        }

        if ($e instanceof ValidateException && !$errorsResolved) {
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

    /**
     * 清除继承距离缓存。
     *
     * 映射表在构造后不可变，缓存条目只增不减；通常无需调用，
     * 常驻进程中映射异常类数量可预期时也不会造成内存压力。
     */
    public function flush(): void
    {
        $this->distanceCache = [];
    }

    private function matchException(Throwable $e): ?ExceptionMapping
    {
        $distances = $this->distances($e::class);
        $best = null;
        $bestDistance = PHP_INT_MAX;
        $bestInterface = 0;

        foreach ($this->map as $class => $mapping) {
            $distance = $distances[$class] ?? PHP_INT_MAX;
            if ($distance === PHP_INT_MAX) {
                continue;
            }

            // 类映射优先于接口映射；同距离、同类型时保留先注册者。
            $interface = ($this->interfaceFlags[$class] ?? false) ? 1 : 0;
            if (
                $best === null
                || $distance < $bestDistance
                || ($distance === $bestDistance && $interface < $bestInterface)
            ) {
                $best = $mapping;
                $bestDistance = $distance;
                $bestInterface = $interface;
            }
        }

        return $best;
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

            // class_implements() 会返回全部祖先接口；若全部按 +1 入队，
            // 子接口与父接口距离相同，更具体的接口映射就无法胜出。
            // 直接接口 = 实现列表中不被列表内其他接口继承的那些。
            $parents = class_parents($current);
            $parents = is_array($parents) ? array_values($parents) : [];
            $directParent = $parents[0] ?? null;

            $interfaces = class_implements($current);
            $interfaces = is_array($interfaces) ? array_values($interfaces) : [];
            $directInterfaces = [];
            foreach ($interfaces as $candidate) {
                foreach ($interfaces as $other) {
                    if ($candidate === $other) {
                        continue;
                    }
                    $otherParents = class_implements($other);
                    if (is_array($otherParents) && isset($otherParents[$candidate])) {
                        continue 2;
                    }
                }
                $directInterfaces[] = $candidate;
            }

            foreach (array_filter([$directParent, ...$directInterfaces], is_string(...)) as $parent) {
                if (!isset($seen[$parent])) {
                    $queue[] = [$parent, $distance + 1];
                }
            }
        }

        return $this->distanceCache[$class] = $result;
    }

    private function isFailureCode(int|BackedEnum $code): bool
    {
        $value = Code::value($code);

        return Code::isValid($value) && Code::parse($value, $this->codePolicy)->isFailure();
    }

    private function resolveCode(int|BackedEnum $code): Code
    {
        $resolved = Code::parse($code, $this->codePolicy);
        $intent   = $resolved->intent();

        if (!in_array($intent, [ResponseIntent::SUCCESS, ResponseIntent::REDIRECT], true)) {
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
