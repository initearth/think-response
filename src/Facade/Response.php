<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Facade;

use Initearth\ThinkResponse\Response as ResponseService;
use think\Facade;

/**
 * @method static \think\Response json(mixed $data = null, \BackedEnum|int $code = 200, array $headers = [], array $options = [])
 * @method static \think\Response success(mixed $data = null, string $message = '', \BackedEnum|int $code = 200, array $headers = [], array $options = [])
 * @method static \think\Response fail(string $message = '', \BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = [])
 * @method static never html(array $config = [])
 * @method static never redirect(string $url, int $code = 302, array $with = [], bool $safe = true)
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
