<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use BackedEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Contracts\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Support\Formatting\DataNormalizer;
use Initearth\ThinkResponse\Support\Formatting\MessageResolver;
use Initearth\ThinkResponse\Support\Formatting\PaginationFormatter;
use Initearth\ThinkResponse\Support\Formatting\ResponseFactory;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;
use think\Paginator;

class Formatter implements FormatterContract, ArrayFormatterContract
{
    private readonly ResponseConfig $config;
    private readonly MessageResolver $messages;
    private readonly DataNormalizer $normalizer;
    private readonly PaginationFormatter $pagination;
    private readonly ResponseFactory $responses;

    public function __construct(ResponseConfig $config, TranslationProvider $translations, EnumDescriptionResolver $descriptions)
    {
        $this->config     = $config;
        $this->messages   = new MessageResolver($config, $translations, $descriptions);
        $this->normalizer = new DataNormalizer($descriptions, $config->enumOutput, $config->locale);
        $this->pagination = new PaginationFormatter($this->normalizer);
        $this->responses  = new ResponseFactory($config);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse
    {
        return $this->build(
            $data,
            $message,
            Code::forIntent($code, true, $this->config->codePolicy),
            null,
            $headers,
            $options
        );
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(string $message = '', BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = []): JsonResponse
    {
        return $this->build(
            null,
            $message,
            Code::forIntent($code, false, $this->config->codePolicy),
            $errors,
            $headers,
            $options
        );
    }

    /** @return array<string, mixed> */
    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null): array
    {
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
     * @param Paginator<mixed> $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array
    {
        return $this->pagination->format($paginator);
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    protected function build(mixed $data, string $message, Code $code, mixed $errors, array $headers, array $options): JsonResponse
    {
        $payload = $this->format($data, $message, $code->value, $errors);

        return $this->responses->create($payload, $code, $headers, $options);
    }

    protected function formatData(mixed $data): mixed
    {
        if ($data instanceof Paginator) {
            return $this->pagination->format($data);
        }

        $data = $this->normalizer->normalize($data);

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

        return $this->normalizer->normalize($errors);
    }
}
