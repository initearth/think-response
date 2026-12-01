<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Contracts;

use BackedEnum;
use Initearth\ThinkResponse\Http\JsonResponse;
use think\Paginator;

interface Formatter
{
    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function fail(string $message = '', BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = []): JsonResponse;

    /** @return array<string, mixed> */
    public function format(mixed $data = null, string $message = '', BackedEnum|int $code = 200, mixed $errors = null, bool $failed = false): array;

    /**
     * @param Paginator<mixed>    $paginator
     * @return array<string, mixed>
     */
    public function paginate(Paginator $paginator): array;
}
