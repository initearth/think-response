<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support;

use Initearth\enum\think\support\enums\HttpStatusCode;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use think\facade\Lang;
use Throwable;

final class Status
{
    public const array MESSAGES = [
        100 => '继续',
        101 => '切换协议',
        200 => '操作成功',
        201 => '创建成功',
        202 => '已接受',
        204 => '处理成功',
        301 => '永久重定向',
        302 => '临时重定向',
        304 => '未修改',
        400 => '请求参数错误',
        401 => '未登录或登录已过期',
        403 => '没有访问权限',
        404 => '请求的资源不存在',
        405 => '请求方法不允许',
        408 => '请求超时',
        409 => '数据冲突',
        413 => '上传内容过大',
        415 => '不支持的媒体类型',
        422 => '验证失败',
        429 => '请求过于频繁',
        500 => '服务器内部错误',
        501 => '服务未实现',
        502 => '网关错误',
        503 => '服务暂不可用',
        504 => '网关超时',
    ];

    public static function message(int $code, string $default = ''): string
    {
        if (isset(self::MESSAGES[$code])) {
            return self::MESSAGES[$code];
        }

        $status = HttpStatusCode::tryFrom($code);
        if ($status !== null) {
            $keys = [
                strtolower(HttpStatusCode::class) . '.' . $code,
                HttpStatusCode::class . '.' . $code,
            ];

            foreach ($keys as $key) {
                try {
                    $message = Lang::get($key);
                    if ($message !== '' && $message !== $key) {
                        return $message;
                    }
                } catch (Throwable) {
                }
            }

            foreach (['response', 'enums'] as $group) {
                $message = ResponseCode::description($status, $group);
                if ($message !== null) {
                    return $message;
                }
            }
        }

        return $default !== '' ? $default : '请求处理失败';
    }

    public static function httpPrefix(int $code): int
    {
        return ResponseCode::httpStatus($code);
    }

    public static function status(int $code): ResponseStatus
    {
        return ResponseCode::status($code);
    }

    public static function businessStatus(int $code): string
    {
        return self::status($code)->value;
    }
}
