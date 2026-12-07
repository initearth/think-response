<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

/**
 * 基础业务码：6 位码前三位为 HTTP 状态码，后三位为业务编号。
 *
 * 与 HttpStatusCode 的区别：
 * - HttpStatusCode：协议状态码（3 位），不承载业务语义；
 * - ResponseCode：业务语义码（6 位），可直接作为 code 传入响应方法。
 *
 * 用法：
 *   $this->response->success($data, '', ResponseCode::SUCCESS);
 *   $this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
 *
 * 内置文案通过 defaultMessages() 提供，未在语言包中覆盖时作为提示语来源；
 * 如需按语言覆盖，把本枚举登记到配置的 enum 列表，并在语言包中按 case 名覆盖。
 */
enum ResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    // 2xx 成功
    case SUCCESS                = 200000;
    case CREATED                = 201000;
    case ACCEPTED               = 202000;

    // 4xx 客户端错误
    case BAD_REQUEST            = 400000;
    case PARAM_ERROR            = 400001;
    case UNAUTHORIZED           = 401000;
    case TOKEN_INVALID          = 401001;
    case TOKEN_EXPIRED          = 401002;
    case FORBIDDEN              = 403000;
    case NOT_FOUND              = 404000;
    case METHOD_NOT_ALLOWED     = 405000;
    case CONFLICT               = 409000;
    case UNSUPPORTED_MEDIA_TYPE = 415000;
    case VALIDATION_FAILED      = 422000;
    case TOO_MANY_REQUESTS      = 429000;

    // 5xx 服务端错误
    case SERVER_ERROR           = 500000;
    case BAD_GATEWAY            = 502000;
    case SERVICE_UNAVAILABLE    = 503000;
    case GATEWAY_TIMEOUT        = 504000;

    /**
     * 内置中文文案，按 case name 索引。
     *
     * 语言包按 case 名覆盖，优先级高于本表。
     */
    public const array MESSAGES = [
        'SUCCESS'                => '操作成功',
        'CREATED'                => '创建成功',
        'ACCEPTED'               => '已接受',
        'BAD_REQUEST'            => '请求参数错误',
        'PARAM_ERROR'            => '参数校验失败',
        'UNAUTHORIZED'           => '未登录或登录已过期',
        'TOKEN_INVALID'          => '登录凭证无效',
        'TOKEN_EXPIRED'          => '登录凭证已过期',
        'FORBIDDEN'              => '没有访问权限',
        'NOT_FOUND'              => '请求的资源不存在',
        'METHOD_NOT_ALLOWED'     => '请求方法不允许',
        'CONFLICT'               => '数据冲突',
        'UNSUPPORTED_MEDIA_TYPE' => '不支持的媒体类型',
        'VALIDATION_FAILED'      => '验证失败',
        'TOO_MANY_REQUESTS'      => '请求过于频繁',
        'SERVER_ERROR'           => '服务器内部错误',
        'BAD_GATEWAY'            => '网关错误',
        'SERVICE_UNAVAILABLE'    => '服务暂不可用',
        'GATEWAY_TIMEOUT'        => '网关超时',
    ];

    /**
     * 内置文案，按 case name 索引；语言包按 case 名覆盖，优先级更高。
     *
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? self::MESSAGES : [];
    }
}
