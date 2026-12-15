<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\facade;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response as ResponseService;
use think\Facade;
use think\response\View as ViewResponse;

/**
 * @method static JsonResponse success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse redirect(mixed $data = null, string $message = '', BackedEnum|int $code = 302, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse error(mixed $errors = null, string $message = '', BackedEnum|int $code = 400, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse fail(mixed $errors = null, string $message = '', BackedEnum|int $code = 500, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static JsonResponse json(mixed $data = null, BackedEnum|int $code = 200, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static ViewResponse jumpSuccess(string $message = '操作成功', ?string $url = null, int $wait = 3, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static ViewResponse jumpError(string $message = '操作失败', ?string $url = null, int $wait = 3, array<string, mixed> $headers = [], array<string, mixed> $options = [])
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
