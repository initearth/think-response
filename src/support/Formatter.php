<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\formatting\DataNormalizer;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\formatting\PaginationFormatter;
use Initearth\ThinkResponse\value\Code;
use think\Paginator;

final readonly class Formatter implements FormatterContract
{
    public function __construct(
        private MessageResolver $messages,
        private DataNormalizer $normalizer,
        private PaginationFormatter $pagination
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array
    {
        return [
            'status'  => $code->status->value,
            'code'    => $code->value,
            'message' => $this->messages->resolve($code, $message),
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
     * @return object|array<array-key, mixed>|bool|int|float|string
     */
    private function formatData(mixed $data): object|array|bool|int|float|string
    {
        if ($data instanceof Paginator) {
            return $this->pagination->format($data);
        }

        if (!is_array($data) && !is_object($data) && !is_scalar($data) && $data !== null) {
            throw new ResponseException('Unsupported data payload.');
        }

        $data = $this->normalizer->normalize($data);

        if ($data === null || $data === []) {
            return (object) [];
        }

        return $data;
    }

    /**
     * @return object|array<array-key, mixed>|bool|int|float|string|null
     */
    private function formatError(mixed $errors): object|array|bool|int|float|string|null
    {
        if ($errors === null || $errors === '' || $errors === []) {
            return (object) [];
        }

        if (is_string($errors)) {
            return ['message' => $errors];
        }

        if (!is_array($errors) && !is_object($errors) && !is_scalar($errors)) {
            throw new ResponseException('Unsupported error payload.');
        }

        return $this->normalizer->normalize($errors);
    }
}
