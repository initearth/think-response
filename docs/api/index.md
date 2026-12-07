---
description: think-response 公开类型与 API 文档导航。
---

# API 参考

## 公开类型

| 类型 | FQCN | 说明 |
| --- | --- | --- |
| [Response](./response.md) | `Initearth\ThinkResponse\Response` | 统一响应服务 |
| [facade\Response](./response.md) | `Initearth\ThinkResponse\facade\Response` | Response 的静态门面 |
| [JsonResponse](./response.md) | `Initearth\ThinkResponse\http\JsonResponse` | 统一 JSON 响应对象 |
| [Service](./service.md) | `Initearth\ThinkResponse\Service` | ThinkPHP 服务 |
| [Formatter](./types.md) | `Initearth\ThinkResponse\contract\Formatter` | 响应格式化契约 |
| [ArrayFormatter](./types.md) | `Initearth\ThinkResponse\contract\ArrayFormatter` | 便于其他包复用的格式化标记契约 |
| [EnumLabeler](./types.md) | `Initearth\ThinkEnums\contract\EnumLabeler` | 枚举文案契约 |
| [DescribedEnum](./types.md) | `Initearth\ThinkResponse\contract\DescribedEnum` | 枚举描述契约 |
| [ResponsiveException](./types.md) | `Initearth\ThinkResponse\contract\ResponsiveException` | 业务异常契约 |
| [CodePolicy](./types.md) | `Initearth\ThinkResponse\enums\CodePolicy` | 业务码校验策略枚举 |
| [EnumOutput](./types.md) | `Initearth\ThinkResponse\enums\EnumOutput` | 枚举实例输出方式枚举 |
| [ExceptionHandlerPolicy](./types.md) | `Initearth\ThinkResponse\enums\ExceptionHandlerPolicy` | 异常处理器接管策略枚举 |
| [ExceptionJsonMode](./types.md) | `Initearth\ThinkResponse\enums\ExceptionJsonMode` | 异常响应协商方式枚举 |
| [ResponseIntent](./types.md) | `Initearth\ThinkResponse\enums\ResponseIntent` | 响应意图枚举 |
| [ResponseStatus](./types.md) | `Initearth\ThinkResponse\enums\ResponseStatus` | 响应状态枚举 |
| [ResponseCode](./types.md) | `Initearth\ThinkResponse\enums\ResponseCode` | 开箱即用的基础业务码枚举 |
| [Code](./types.md) | `Initearth\ThinkResponse\value\Code` | 业务码解析结果 |
| [ResponseConfig](./types.md) | `Initearth\ThinkResponse\value\ResponseConfig` | 校验后的完整配置 |
| [ResponseContext](./types.md) | `Initearth\ThinkResponse\value\ResponseContext` | 请求级响应上下文 |
| [DefaultConfig](./types.md) | `Initearth\ThinkResponse\value\DefaultConfig` | 包内默认配置来源 |
| [ExceptionConfig](./types.md) | `Initearth\ThinkResponse\value\ExceptionConfig` | 异常响应配置 |
| [ExceptionMapping](./types.md) | `Initearth\ThinkResponse\value\ExceptionMapping` | 单条异常映射规则 |
| [ExceptionContext](./types.md) | `Initearth\ThinkResponse\value\ExceptionContext` | 异常解析结果 |
| [ResponseException](./exception.md) | `Initearth\ThinkResponse\exception\ResponseException` | 包异常基类 |
| [Handle](./exception.md) | `Initearth\ThinkResponse\exception\Handle` | 内置异常处理器 |

## 快速浏览

```php
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\facade\Response as FacadeResponse;

// 构造函数注入
final class Controller
{
    public function __construct(private Response $response)
    {
    }

    public function index()
    {
        return $this->response->success(['id' => 1]);
    }
}

// 静态门面
return FacadeResponse::error(['email' => ['格式错误']], '验证失败');
```

## 稳定契约

对外公开方法、配置键与异常类型视为稳定契约，变更通过新增方法与 `@deprecated` 标记进行，不做破坏性修改。
