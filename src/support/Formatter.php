<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use BackedEnum;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\formatting\DataNormalizer;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\formatting\PaginationFormatter;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\Paginator;

final readonly class Formatter implements FormatterContract, ArrayFormatterContract
{
    public function __construct(
        private ResponseConfig $config,
        private MessageResolver $messages,
        private DataNormalizer $normalizer,
        private PaginationFormatter $pagination,
        private ResponseFactory $responses
    ) {
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(
        array|object|bool|int|float|string|null $data = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            $data,
            $message,
            Code::forIntent($code, ResponseStatus::Success, $this->config->codePolicy),
            null,
            $headers,
            $options
        );
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function error(
        string $message = '',
        BackedEnum|int $code = 400,
        array|object|bool|int|float|string|null $errors = null,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            null,
            $message,
            Code::forIntent($code, ResponseStatus::Error, $this->config->codePolicy),
            $errors,
            $headers,
            $options
        );
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(
        string $message = '',
        BackedEnum|int $code = 500,
        array|object|bool|int|float|string|null $errors = null,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->build(
            null,
            $message,
            Code::forIntent($code, ResponseStatus::Fail, $this->config->codePolicy),
            $errors,
            $headers,
            $options
        );
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @return array<string, mixed>
     */
    public function format(
        array|object|bool|int|float|string|null $data = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array|object|bool|int|float|string|null $errors = null
    ): array {
        $parsed = Code::from($code, $this->config->codePolicy);

        return [
            'status'  => $parsed->status->value,
            'code'    => $parsed->value,
            'message' => $this->messages->resolve($parsed, $message),
            'data'    => $this->formatData($data),
            'error'   => $this->formatError($errors),
        ];
    }

    /**
     * @param Paginator<array<array-key, mixed>|object|bool|int|float|string|null> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array
    {
        return $this->pagination->format($paginator);
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    private function build(
        array|object|bool|int|float|string|null $data,
        string $message,
        Code $code,
        array|object|bool|int|float|string|null $errors,
        array $headers,
        array $options
    ): JsonResponse {
        $payload = $this->format($data, $message, $code->value, $errors);

        return $this->responses->create($payload, $code, $headers, $options);
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $data
     * @return object|array<array-key, mixed>|bool|int|float|string
     */
    private function formatData(array|object|bool|int|float|string|null $data): object|array|bool|int|float|string
    {
        if ($data instanceof Paginator) {
            return $this->pagination->format($data);
        }

        $data = $this->normalizer->normalize($data);

        if ($data === null || $data === []) {
            return (object) [];
        }

        return $data;
    }

    /**
     * @param array<array-key, mixed>|object|bool|int|float|string|null $errors
     * @return object|array<array-key, mixed>|bool|int|float|string|null
     */
    private function formatError(array|object|bool|int|float|string|null $errors): object|array|bool|int|float|string|null
    {
        if ($errors === null || $errors === '' || $errors === []) {
            return (object) [];
        }

        if (is_string($errors)) {
            return ['message' => $errors];
        }

        return $this->normalizer->normalize($errors);
    }
}
