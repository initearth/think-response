---
description: 可选异常处理器的开启方式、请求协商、异常映射与自定义异常。
---

# 异常处理

## 默认不接管

内置处理器默认关闭（`exception.enable => false`），安装不会替换宿主项目的 `think\exception\Handle`。需要统一异常响应时，发布配置并显式开启：

```php
'exception' => [
    'enable'    => true,
    'json_mode' => 'negotiate',
],
```

开启后，服务会在注册阶段接管默认异常处理器。

## 接管策略

宿主项目可能已经在 `app/provider.php` 中自定义了 `think\exception\Handle`。是否接管由 `exception.handler` 决定：

| 值 | 行为 |
| --- | --- |
| `auto`（默认） | 宿主未绑定 `think\exception\Handle` 时接管；宿主已绑定则跳过接管并记录告警 |
| `replace` | 始终接管，覆盖宿主已有绑定并记录告警 |
| `skip` | 完全不接管，保留宿主原有处理器 |

```php
'exception' => [
    'enable'    => true,
    'handler'   => 'replace',
    'json_mode' => 'negotiate',
],
```

框架自身从不绑定 `think\exception\Handle`，因此判定为「宿主已绑定」即表示宿主在 `app/provider.php` 中自定义过异常处理器。默认的 `auto` 策略不会静默覆盖宿主实现：需要统一接管时显式改为 `replace`，需要完全交还宿主时使用 `skip`。

接管与跳过都会通过 `think\facade\Log::warning()` 记录告警，日志不可用时静默跳过，不影响应用启动。

::: warning 注册顺序
「宿主已绑定」只在 think-response 的 `register()` 执行那一刻判定，早于该时刻的绑定才会被 `auto` 策略识别。把 `think\exception\Handle` 的绑定放进 `app/provider.php` 最稳妥——框架在构造应用时即完成绑定；写在 `AppInit` 事件里同样早于服务注册。

若宿主在更晚的时机才绑定（典型情况：宿主自己的服务在 `vendor/services.php` 中排在 think-response 之后），think-response 会先按 `auto` 接管，宿主随后的绑定再把处理器换回宿主实现。这种顺序下若要稳定保留宿主处理器，请显式设置 `exception.handler => skip`。
:::

::: warning 接管后
`replace` 会覆盖宿主异常处理器，宿主原有的异常响应格式与自定义映射将不再生效。覆盖前请确认 `json_mode` 与 `map` 规则符合预期。
:::

## 请求协商

`json_mode` 决定哪些请求返回 JSON：

| 值 | 行为 |
| --- | --- |
| `negotiate`（默认） | `Accept` 含 JSON 媒体类型、AJAX 或 JSON 请求体 |
| `always` | 所有请求 |
| `never` | 交还框架默认处理器 |

`negotiate` 模式下，非法或越界的 `q` 值按 0 处理，不会误判为接受 JSON。

## 异常映射

`map` 按异常类的继承距离匹配，距离按异常类缓存：

```php
'exception' => [
    'enable'    => true,
    'json_mode' => 'negotiate',
    'debug'     => null,
    'map'       => [
        \think\exception\ValidateException::class => [
            'code'    => 422,
            'message' => '验证失败',
            'expose'  => false,
        ],
    ],
],
```

| 字段 | 说明 |
| --- | --- |
| `code` | 业务码（int 或 int-backed 的 BackedEnum），前三位同时决定 HTTP 状态码 |
| `message` | 对外显示的消息 |
| `expose` | 是否用异常自身消息覆盖 `message`（默认 false） |
| `error` | 覆盖 `error` 字段 |
| `headers` | 附加响应头 |
| `options` | 传递给响应对象的选项 |

`code` 传枚举时必须是 int-backed 枚举：业务码前三位要决定 HTTP 状态码，string-backed 枚举无法满足。配置期即会拦下——`strict` 下抛出 `ResponseException` 并指明出问题的枚举类与 case，`coerce` 下回落为 500。

映射按继承距离匹配；配置中给出 `map` 时完整替换默认规则。`expose = true` 时用异常自身消息覆盖配置消息；未匹配异常只有在 `debug` 生效时才暴露原始消息。

响应中不会附带调用栈或文件行号，详细异常信息交给框架日志。

## 自定义异常

实现 `ResponsiveException` 的异常可优先提供业务码与消息：

```php
use Initearth\ThinkResponse\contract\ResponsiveException;

final class BusinessException extends \RuntimeException implements ResponsiveException
{
    public function __construct(private readonly int $businessCode, ?string $message = null)
    {
        parent::__construct($message ?? '业务处理失败');
    }

    public function responseCode(): int
    {
        return $this->businessCode;
    }

    public function responseMessage(): ?string
    {
        return $this->getMessage();
    }
}
```

## 下一步

- [配置参考](./configuration.md)
- [API · 异常](../api/exception.md)
