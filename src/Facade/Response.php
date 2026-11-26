<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Facade;

use Initearth\ThinkResponse\Response as ResponseService;
use think\Facade;

/**
 * @method static \think\Response success(mixed $data = null, string $message = '', \BackedEnum|int $code = 200, array $headers = [], array $options = [])
 * @method static \think\Response ok(string $message = '', \BackedEnum|int $code = 200, array $headers = [], array $options = [])
 * @method static \think\Response localize(\BackedEnum|int $code = 200, array $headers = [], array $options = [])
 * @method static \think\Response created(mixed $data = null, string $message = '', string $location = '', array $headers = [], array $options = [])
 * @method static \think\Response accepted(mixed $data = null, string $message = '', string $location = '', array $headers = [], array $options = [])
 * @method static \think\Response noContent(string $message = '', array $headers = [], array $options = [])
 * @method static \think\Response fail(string $message = '', \BackedEnum|int $code = 500, mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorBadRequest(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorUnauthorized(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorForbidden(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorNotFound(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorMethodNotAllowed(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static \think\Response errorInternal(string $message = '', mixed $errors = null, array $headers = [], array $options = [])
 * @method static never html(string $message = '', mixed $data = null, \BackedEnum|int $code = 200, mixed $errors = null, ?string $url = null, ?bool $back = null, int $wait = 3, array $headers = [], array $options = [])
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
