<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use BackedEnum;
use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use InvalidArgumentException;
use think\contract\Arrayable;
use think\helper\Arr;
use think\Paginator;
use think\Response as ThinkResponse;
use Throwable;

class Formatter implements FormatterContract
{
    private const int MAX_NORMALIZE_DEPTH = 64;

    private const array DEFAULT_CONFIG = [
        'error_code'      => false,
        'enum'            => null,
        'fields'          => [],
        'locale'          => 'enums',
        'paginate_key'    => 'data',
        'messages'        => [],
        'strict_code'     => false,
        'default_message' => [
            'success' => '操作成功',
            'fail'    => '操作失败',
        ],
    ];

    protected readonly array $config;

    private array $messageCache = [];

    public function __construct(array $config = [])
    {
        $this->config = array_replace_recursive(self::DEFAULT_CONFIG, $config);
        $this->validateConfig();
    }

    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->build($data, $message, $code, null, false, $headers, $options);
    }

    public function fail(string $message = '', BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = []): ThinkResponse
    {
        return $this->build(null, $message, $code, $errors, true, $headers, $options);
    }

    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null, bool $failed = false): array
    {
        $code = $this->normalizeCode($code);

        $payload = [
            'status'  => ResponseCode::status($code)->value,
            'code'    => $code,
            'message' => $this->resolveMessage($code, $message, $failed),
            'data'    => $this->formatData($data),
            'error'   => $this->formatError($errors),
        ];

        return $this->applyFields($payload);
    }

    public function paginate(Paginator $paginator): array
    {
        $key       = (string) ($this->config['paginate_key'] ?? 'data');
        $items     = $this->normalize($paginator->items());
        $lastPage  = $paginator->lastPage();

        return [
            $key   => $items ?? [],
            'meta' => [
                'pagination' => [
                    'count'        => $paginator->count(),
                    'per_page'     => $paginator->listRows(),
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $lastPage,
                    'total'        => $this->paginatorTotal($paginator),
                    'total_pages'  => $lastPage,
                    'has_more'     => $paginator->hasMore(),
                    'links'        => $this->paginationLinks($paginator),
                ],
            ],
        ];
    }

    protected function build(mixed $data, string $message, BackedEnum|int $code, mixed $errors, bool $failed, array $headers, array $options): ThinkResponse
    {
        $code       = $this->normalizeCode($code);
        $httpStatus = $this->httpStatus($code, $failed);

        if (in_array($httpStatus, [
            HttpStatusCode::HTTP_NO_CONTENT->value,
            205,
        ], true)) {
            return ThinkResponse::create('', 'html', $httpStatus)
                ->header($headers)
                ->options($options);
        }

        $payload = $this->format($data, $message, $code, $errors, $failed);

        return ThinkResponse::create($payload, 'json', $httpStatus)
            ->header($headers)
            ->options($options);
    }

    protected function normalizeCode(BackedEnum|int $code): int
    {
        return ResponseCode::normalize($code, (bool) ($this->config['strict_code'] ?? false));
    }

    protected function httpStatus(int $code, bool $failed): int
    {
        if ($failed) {
            $errorCode = $this->config['error_code'] ?? false;

            if ($errorCode !== false && in_array((int) $errorCode, [
                HttpStatusCode::HTTP_OK->value,
                HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value,
            ], true)) {
                return (int) $errorCode;
            }
        }

        return ResponseCode::httpStatus($code);
    }

    protected function resolveMessage(int $code, string $message, bool $failed): string
    {
        if ($message !== '') {
            return $message;
        }

        $langMessage = $this->langMessage($code);

        if ($langMessage !== null) {
            return $langMessage;
        }

        $messages = (array) ($this->config['messages'] ?? []);

        if (isset($messages[$code]) && is_string($messages[$code]) && $messages[$code] !== '') {
            return $messages[$code];
        }

        $defaults = (array) ($this->config['default_message'] ?? []);
        $default  = $failed
            ? (string) ($defaults['fail'] ?? '操作失败')
            : (string) ($defaults['success'] ?? '操作成功');

        return Status::message(Status::httpPrefix($code), $default);
    }

    protected function langMessage(int $code): ?string
    {
        $configured = $this->config['enum'] ?? null;
        $enums      = is_array($configured) ? array_values($configured) : ($configured === null || $configured === '' ? [] : [$configured]);

        if ($enums === []) {
            return null;
        }

        $locale   = trim((string) ($this->config['locale'] ?? ''));
        $cacheKey = implode('|', [$code, implode(',', array_map('strval', $enums)), $locale]);

        if (array_key_exists($cacheKey, $this->messageCache)) {
            return $this->messageCache[$cacheKey];
        }

        $message = null;

        foreach ($enums as $enum) {
            if (!is_string($enum)) {
                continue;
            }

            $enum = trim($enum);
            if ($enum === '' || !enum_exists($enum) || !is_subclass_of($enum, BackedEnum::class)) {
                continue;
            }

            $case = ResponseCode::case($enum, $code);
            if ($case === null) {
                continue;
            }

            $message = ResponseCode::description($case, $locale);
            if ($message !== null && $message !== '') {
                break;
            }
        }

        return $this->messageCache[$cacheKey] = $message;
    }

    protected function formatData(mixed $data): mixed
    {
        if ($data instanceof Paginator) {
            return $this->paginate($data);
        }

        $data = $this->normalize($data);

        if ($data === null || (is_array($data) && $data === [])) {
            return (object) [];
        }

        return $data;
    }

    protected function formatError(mixed $errors): mixed
    {
        if ($errors === null || $errors === '' || $errors === []) {
            return (object) [];
        }

        if (is_string($errors)) {
            return ['message' => $errors];
        }

        return $this->normalize($errors);
    }

    protected function normalize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::MAX_NORMALIZE_DEPTH) {
            throw new InvalidArgumentException('Maximum normalization depth exceeded.');
        }

        if ($value instanceof Arrayable) {
            return $this->normalize($value->toArray(), $depth + 1);
        }

        if ($value instanceof \JsonSerializable) {
            return $this->normalize($value->jsonSerialize(), $depth + 1);
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return $this->normalize($value->toArray(), $depth + 1);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->normalize($item, $depth + 1);
            }
        }

        return $value;
    }

    protected function paginatorTotal(Paginator $paginator): ?int
    {
        try {
            return $paginator->total();
        } catch (Throwable) {
            return null;
        }
    }

    protected function paginationLinks(Paginator $paginator): array
    {
        $current  = $paginator->currentPage();
        $previous = null;
        $next     = null;

        // 部分 Paginator 实现不提供 URL 生成能力，失败时仅省略 links。
        try {
            $urls = $paginator->getUrlRange(
                max(1, $current - 1),
                $current + 1
            );

            if ($current > 1) {
                $previous = $urls[$current - 1] ?? null;
            }

            if ($paginator->hasMore()) {
                $next = $urls[$current + 1] ?? null;
            }
        } catch (Throwable) {
        }

        return [
            'previous' => $previous,
            'next'     => $next,
        ];
    }

    protected function applyFields(array $payload): array
    {
        $original = $payload;
        $result   = $payload;
        $removals = [];
        $aliases  = [];

        foreach ((array) ($this->config['fields'] ?? []) as $field => $options) {
            $options = is_array($options) ? $options : ['show' => (bool) $options];
            $show    = (bool) ($options['show'] ?? true);
            $alias   = (string) ($options['alias'] ?? $field);

            if (str_contains($field, '.')) {
                if (!Arr::has($original, $field)) {
                    continue;
                }

                if (!$show) {
                    $removals[] = $field;
                    continue;
                }

                if ($alias !== $field) {
                    $removals[]       = $field;
                    $aliases[$alias] = Arr::get($original, $field);
                }

                continue;
            }

            if (!array_key_exists($field, $original)) {
                continue;
            }

            if (!$show) {
                $removals[] = $field;
                continue;
            }

            if ($alias !== $field) {
                $removals[]       = $field;
                $aliases[$alias] = $original[$field];
            }
        }

        foreach ($removals as $field) {
            if (str_contains($field, '.')) {
                Arr::forget($result, $field);
                continue;
            }

            unset($result[$field]);
        }

        foreach ($aliases as $alias => $value) {
            if (str_contains($alias, '.')) {
                Arr::set($result, $alias, $value);
                continue;
            }

            $result[$alias] = $value;
        }

        return $result;
    }

    protected static function defaultConfig(): array
    {
        return self::DEFAULT_CONFIG;
    }

    private function validateConfig(): void
    {
        $errorCode = $this->config['error_code'] ?? false;
        if ($errorCode !== false && !in_array((int) $errorCode, [
            HttpStatusCode::HTTP_OK->value,
            HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR->value,
        ], true)) {
            throw new InvalidArgumentException('response.error_code must be false, 200 or 500.');
        }

        $configuredEnum = $this->config['enum'] ?? null;
        if ($configuredEnum !== null && !is_string($configuredEnum) && !is_array($configuredEnum)) {
            throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
        }

        $enumClasses = is_array($configuredEnum)
            ? $configuredEnum
            : ($configuredEnum === null || $configuredEnum === '' ? [] : [$configuredEnum]);

        foreach ($enumClasses as $enumClass) {
            if (!is_string($enumClass) || !enum_exists($enumClass) || !is_subclass_of($enumClass, BackedEnum::class)) {
                throw new InvalidArgumentException('response.enum must be a backed enum class or a list of them.');
            }
        }

        $fields = (array) ($this->config['fields'] ?? []);
        $aliases = [];

        foreach ($fields as $field => $options) {
            $options = is_array($options) ? $options : ['show' => (bool) $options];
            if (!(bool) ($options['show'] ?? true)) {
                continue;
            }

            $alias = (string) ($options['alias'] ?? $field);
            if (isset($aliases[$alias])) {
                throw new InvalidArgumentException(sprintf('Duplicate response field alias: %s', $alias));
            }

            $aliases[$alias] = $field;
        }

        foreach ($fields as $field => $options) {
            if (!str_contains($field, '.')) {
                continue;
            }

            $root = strstr($field, '.', true);
            if (!is_string($root) || !isset($fields[$root])) {
                continue;
            }

            $rootOptions = is_array($fields[$root]) ? $fields[$root] : ['show' => (bool) $fields[$root]];
            $rootAlias   = (string) ($rootOptions['alias'] ?? $root);
            if ($rootAlias !== $root) {
                throw new InvalidArgumentException(sprintf(
                    'Nested field %s must be rewritten with alias %s.',
                    $field,
                    $rootAlias
                ));
            }
        }
    }
}
