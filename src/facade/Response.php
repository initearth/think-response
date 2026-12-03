<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\facade;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response as ResponseService;
use think\Facade;

/**
 * @method static JsonResponse success(array<array-key, mixed>|object|bool|int|float|string|null $data = null, string $message = '', BackedEnum|int $code = 200, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse error(string $message = '', BackedEnum|int $code = 400, array<array-key, mixed>|object|bool|int|float|string|null $errors = null, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse fail(string $message = '', BackedEnum|int $code = 500, array<array-key, mixed>|object|bool|int|float|string|null $errors = null, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 *
 * @see ResponseService
 */
final class Response extends Facade
{
    #[\Override]
    protected static function getFacadeClass(): string
    {
        return ResponseService::class;
    }
}
