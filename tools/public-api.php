<?php

declare(strict_types=1);

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\contract\ArrayFormatter;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\contract\ResponsiveException;
use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\EnumOutput;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\enums\ExceptionJsonMode;
use Initearth\ThinkResponse\enums\ResponseCode;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\facade\Response as ResponseFacade;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\DefaultConfig;
use Initearth\ThinkResponse\value\ExceptionConfig;
use Initearth\ThinkResponse\value\ExceptionContext;
use Initearth\ThinkResponse\value\ExceptionMapping;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;

require_once dirname(__DIR__) . '/vendor/autoload.php';

/**
 * 公开类型清单。
 *
 * 这里列出的类型构成对外稳定契约：公开方法、配置键与异常类型视为稳定契约，
 * 变更通过新增方法与 `@deprecated` 标记进行。清单同时驱动两件事：
 *
 * - `tools/check-public-api.php`：README 与文档站的公开类型表必须与本清单一致；
 * - `tools/check-api-docs.php`：这些类型的公开方法签名必须出现在对应文档页。
 *
 * @return list<array{class: class-string, doc: string, summary: string, link: string, label?: string}>
 */
function publicApiTypes(): array
{
    return [
        [
            'class'   => Response::class,
            'doc'     => 'docs/api/response.md',
            'summary' => '统一响应服务',
            'link'    => './response.md',
        ],
        [
            'class'   => ResponseFacade::class,
            'doc'     => 'docs/api/response.md',
            'summary' => 'Response 的静态门面',
            'link'    => './response.md',
            'label'   => 'facade\Response',
        ],
        [
            'class'   => JsonResponse::class,
            'doc'     => 'docs/api/response.md',
            'summary' => '统一 JSON 响应对象',
            'link'    => './response.md',
        ],
        [
            'class'   => Service::class,
            'doc'     => 'docs/api/service.md',
            'summary' => 'ThinkPHP 服务',
            'link'    => './service.md',
        ],
        [
            'class'   => Formatter::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '响应格式化契约',
            'link'    => './types.md',
        ],
        [
            'class'   => ArrayFormatter::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '便于其他包复用的格式化标记契约',
            'link'    => './types.md',
        ],
        [
            'class'   => EnumLabeler::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '枚举文案契约',
            'link'    => './types.md',
        ],
        [
            'class'   => DescribedEnum::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '枚举描述契约',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponsiveException::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '业务异常契约',
            'link'    => './types.md',
        ],
        [
            'class'   => CodePolicy::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '业务码校验策略枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => EnumOutput::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '枚举实例输出方式枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => ExceptionHandlerPolicy::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '异常处理器接管策略枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => ExceptionJsonMode::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '异常响应协商方式枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseIntent::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '响应意图枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseStatus::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '响应状态枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseCode::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '开箱即用的基础业务码枚举',
            'link'    => './types.md',
        ],
        [
            'class'   => Code::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '业务码解析结果',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseConfig::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '校验后的完整配置',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseContext::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '请求级响应上下文',
            'link'    => './types.md',
        ],
        [
            'class'   => DefaultConfig::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '包内默认配置来源',
            'link'    => './types.md',
        ],
        [
            'class'   => ExceptionConfig::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '异常响应配置',
            'link'    => './types.md',
        ],
        [
            'class'   => ExceptionMapping::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '单条异常映射规则',
            'link'    => './types.md',
        ],
        [
            'class'   => ExceptionContext::class,
            'doc'     => 'docs/api/types.md',
            'summary' => '异常解析结果',
            'link'    => './types.md',
        ],
        [
            'class'   => ResponseException::class,
            'doc'     => 'docs/api/exception.md',
            'summary' => '包异常基类',
            'link'    => './exception.md',
        ],
        [
            'class'   => Handle::class,
            'doc'     => 'docs/api/exception.md',
            'summary' => '内置异常处理器',
            'link'    => './exception.md',
        ],
    ];
}
