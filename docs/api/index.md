---
description: think-response 公开类型与 API 文档导航。
---

# API 参考

## 公开类型

| 类型 | FQCN | 说明 |
| --- | --- | --- |
| [Response](./response.md) | `Initearth\ThinkResponse\Response` | 统一响应服务 |
| [Service](./service.md) | `Initearth\ThinkResponse\Service` | ThinkPHP 服务 |
| `Initearth\ThinkResponse\facade\Response` | Facade | `Response` 的静态门面 |
| [契约与类型](./types.md) | `Initearth\ThinkResponse\contract\*` | Formatter / ArrayFormatter / EnumLabeler 等 |
| [枚举](./types.md#枚举) | `Initearth\ThinkResponse\enums\*` | CodePolicy / EnumOutput / ExceptionJsonMode / ResponseCode 等 |
| [异常](./exception.md) | `Initearth\ThinkResponse\exception\*` | ResponseException / Handle |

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
