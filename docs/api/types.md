---
description: 契约、枚举与值对象的公开签名与语义。
---

# 契约与类型

## 契约

### Formatter

```php
interface Formatter
{
    public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array;
    public function paginate(Paginator $paginator): array;
}
```

`ArrayFormatter extends Formatter`，作为便于其他包复用的标记契约。

### EnumLabeler

```php
interface EnumLabeler
{
    public function label(BackedEnum $case, string $locale = 'enums'): ?string;
}
```

返回 `null` 表示没有可用标签。默认实现 `EnumLabelerAdapter` 透传 think-enums 的 `EnumI18n::tryLabel()`：只在语言包或枚举内置文案命中时返回文案，纯 case 名回退视为未配置。

`EnumI18n` 不可用时降级为 `NullEnumLabeler`：恒返回 `null`，让响应链路回落到内置 HTTP 状态码描述与 `default_message` 兜底。

### DescribedEnum

```php
interface DescribedEnum
{
    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string;
}
```

用于自定义枚举描述逻辑，优先于 `EnhancedEnum` 的内置文案。

### ResponsiveException

```php
interface ResponsiveException
{
    public function responseCode(): int;
    public function responseMessage(): ?string;
}
```

实现此接口的异常在异常响应中优先提供业务码与消息。

## 枚举

| 枚举 | 成员 | 说明 |
| --- | --- | --- |
| `CodePolicy` | `STRICT` / `COERCE` | 业务码校验策略 |
| `EnumOutput` | `VALUE` / `DESCRIPTION` / `LABEL_VALUE` | 枚举实例输出方式 |
| `ExceptionHandlerPolicy` | `AUTO` / `REPLACE` / `SKIP` | 异常处理器接管策略 |
| `ExceptionJsonMode` | `NEGOTIATE` / `ALWAYS` / `NEVER` | 异常响应协商方式 |
| `ResponseIntent` | `SUCCESS` / `REDIRECT` / `ERROR` / `FAIL` | 响应意图 |
| `ResponseStatus` | `SUCCESS` / `ERROR` / `FAIL` | 响应状态 |
| [`ResponseCode`](#responsecode) | 19 个基础业务码 | 开箱即用的 6 位业务码 |

`CodePolicy::fromStrict(bool $strict)` 可将布尔值转换为策略枚举。

### ExceptionHandlerPolicy

`Initearth\ThinkResponse\enums\ExceptionHandlerPolicy` 决定内置异常处理器是否接管宿主已绑定的 `think\exception\Handle`：

| 成员 | 值 | 行为 |
| --- | --- | --- |
| `AUTO` | `auto` | 宿主未绑定时接管；宿主已绑定则跳过并记录告警（默认） |
| `REPLACE` | `replace` | 始终接管，覆盖宿主已有绑定并记录告警 |
| `SKIP` | `skip` | 完全不接管，保留宿主原有处理器 |

### ResponseCode

`Initearth\ThinkResponse\enums\ResponseCode` 是开箱即用的基础业务码，6 位码前三位为 HTTP 状态码，后三位为业务编号：

| 分组 | 成员 |
| --- | --- |
| 2xx 成功 | `SUCCESS`(200000) / `CREATED`(201000) / `ACCEPTED`(202000) |
| 4xx 客户端错误 | `BAD_REQUEST`(400000) / `PARAM_ERROR`(400001) / `UNAUTHORIZED`(401000) / `TOKEN_INVALID`(401001) / `TOKEN_EXPIRED`(401002) / `FORBIDDEN`(403000) / `NOT_FOUND`(404000) / `METHOD_NOT_ALLOWED`(405000) / `CONFLICT`(409000) / `UNSUPPORTED_MEDIA_TYPE`(415000) / `VALIDATION_FAILED`(422000) / `TOO_MANY_REQUESTS`(429000) |
| 5xx 服务端错误 | `SERVER_ERROR`(500000) / `BAD_GATEWAY`(502000) / `SERVICE_UNAVAILABLE`(503000) / `GATEWAY_TIMEOUT`(504000) |

内置中文文案通过 `defaultMessages()` 提供。把本枚举登记到配置的 `enum` 列表后，`message` 留空即可得到对应提示语；未登记时提示语回落到 `default_message`。

```php
use Initearth\ThinkResponse\enums\ResponseCode;

$this->response->success($data, '', ResponseCode::SUCCESS);
$this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
$this->response->fail(null, '', ResponseCode::SERVER_ERROR);
```

`ResponseStatus` 同时提供 `MESSAGES` 常量与 `defaultMessages()`，作为 `default_message` 配置缺省时的兜底文案。

## 值对象

除 `DefaultConfig`（含进程内静态缓存）外，`Initearth\ThinkResponse\value` 下的类型均为 `final readonly`：

| 类型 | 说明 |
| --- | --- |
| `Code` | 业务码、HTTP 状态与响应状态的解析结果 |
| `ResponseConfig` | 校验后的完整配置 |
| `DefaultConfig` | 包内默认配置来源，进程内只解析一次 |
| `ExceptionConfig` | 异常响应配置，含 `handler` 接管策略 |
| `ExceptionMapping` | 单条异常映射规则 |
| `ExceptionContext` | 异常解析结果 |

这些类型不依赖 ThinkPHP 容器，可在单元测试中独立构造。
