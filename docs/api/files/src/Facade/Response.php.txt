<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Facade;

use Initearth\ThinkResponse\Response as ResponseService;
use think\Facade;

/**
 * @method static \Initearth\ThinkResponse\Http\JsonResponse success(mixed $data = null, string $message = '', \BackedEnum|int $code = 200, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 * @method static \Initearth\ThinkResponse\Http\JsonResponse fail(string $message = '', \BackedEnum|int $code = 500, mixed $errors = null, array<string, mixed> $headers = [], array<string, mixed> $options = [])
 *
 * @see \Initearth\ThinkResponse\Response
 */
class Response extends Facade
{
    protected static function getFacadeClass(): string
    {
        return ResponseService::class;
    }
}
