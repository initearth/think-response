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

`Initearth\ThinkEnums\contract\EnumLabeler` 由 think-enums 定义，`EnumI18n` 直接实现；think-response 不再维护适配器层。

```php
interface EnumLabeler
{
    public function tryLabel(BackedEnum $case, string $group = EnhancedEnum::DEFAULT_GROUP): ?string;
}
```

返回 `null` 表示没有可用标签：只在语言包或枚举内置文案命中时返回文案，纯 case 名回退视为未配置。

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

### CodePolicy

```php
public static function fromStrict(bool $strict): self;
```

`fromStrict(bool $strict)` 可将布尔值转换为策略枚举：`true` 对应 `STRICT`，`false` 对应 `COERCE`。

### EnumOutput

纯枚举，无公开方法。成员含义见上表。

### ExceptionHandlerPolicy

`Initearth\ThinkResponse\enums\ExceptionHandlerPolicy` 决定内置异常处理器是否接管宿主已绑定的 `think\exception\Handle`：

| 成员 | 值 | 行为 |
| --- | --- | --- |
| `AUTO` | `auto` | 宿主未绑定时接管；宿主已绑定则跳过并记录告警（默认） |
| `REPLACE` | `replace` | 始终接管，覆盖宿主已有绑定并记录告警 |
| `SKIP` | `skip` | 完全不接管，保留宿主原有处理器 |

### ExceptionJsonMode

纯枚举，无公开方法。成员含义见上表。

### ResponseIntent

`ResponseIntent` 是状态码分类的唯一入口，成员含义见上表。

```php
public static function fromHttpStatus(int $httpStatus): self;
public function defaultCode(): int;
public function rangeLabel(): string;
public function responseStatus(): ResponseStatus;
```

`fromHttpStatus()` 按 HTTP 状态码判定意图；`defaultCode()` 给出意图默认业务码；`rangeLabel()` 给出错误提示中的区间标签；`responseStatus()` 把四态意图映射为响应负载使用的三态状态（重定向属于成功状态）。

### ResponseStatus

```php
public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array;
```

`defaultMessages()` 返回内置中文文案（按 case name 索引），作为 `default_message` 配置缺省时的兜底文案；语言包按 case 名覆盖，优先级更高。`MESSAGES` 常量公开同一份文案。

### ResponseCode

`Initearth\ThinkResponse\enums\ResponseCode` 是开箱即用的基础业务码，6 位码前三位为 HTTP 状态码，后三位为业务编号：

| 分组 | 成员 |
| --- | --- |
| 2xx 成功 | `SUCCESS`(200000) / `CREATED`(201000) / `ACCEPTED`(202000) |
| 4xx 客户端错误 | `BAD_REQUEST`(400000) / `PARAM_ERROR`(400001) / `UNAUTHORIZED`(401000) / `TOKEN_INVALID`(401001) / `TOKEN_EXPIRED`(401002) / `FORBIDDEN`(403000) / `NOT_FOUND`(404000) / `METHOD_NOT_ALLOWED`(405000) / `CONFLICT`(409000) / `UNSUPPORTED_MEDIA_TYPE`(415000) / `VALIDATION_FAILED`(422000) / `TOO_MANY_REQUESTS`(429000) |
| 5xx 服务端错误 | `SERVER_ERROR`(500000) / `BAD_GATEWAY`(502000) / `SERVICE_UNAVAILABLE`(503000) / `GATEWAY_TIMEOUT`(504000) |

```php
public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array;
```

内置中文文案通过 `defaultMessages()` 提供。把本枚举登记到配置的 `enum` 列表后，`message` 留空即可得到对应提示语；未登记时提示语回落到 `default_message`。

```php
use Initearth\ThinkResponse\enums\ResponseCode;

$this->response->success($data, '', ResponseCode::SUCCESS);
$this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
$this->response->fail(null, '', ResponseCode::SERVER_ERROR);
```

## 值对象

除 `DefaultConfig`（含进程内静态缓存）外，`Initearth\ThinkResponse\value` 下的类型均为 `final readonly`：

| 类型 | 说明 |
| --- | --- |
| `Code` | 业务码、HTTP 状态与响应状态的解析结果 |
| `ResponseConfig` | 校验后的完整配置 |
| `ResponseContext` | 请求级响应上下文，携带语言包分组 |
| `DefaultConfig` | 包内默认配置来源，进程内只解析一次 |
| `ExceptionConfig` | 异常响应配置，含 `handler` 接管策略 |
| `ExceptionMapping` | 单条异常映射规则 |
| `ExceptionContext` | 异常解析结果 |

这些类型不依赖 ThinkPHP 容器，可在单元测试中独立构造。

### Code

```php
public static function value(BackedEnum|int $code): int;
public static function isValid(int $code): bool;
public static function httpStatus(BackedEnum|int $code): int;
public static function status(BackedEnum|int $code): ResponseStatus;
public static function parse(BackedEnum|int $value, CodePolicy $policy = CodePolicy::STRICT): self;
public static function forIntent(BackedEnum|int $value, ResponseIntent $intent, CodePolicy $policy = CodePolicy::STRICT): self;
public function intent(): ResponseIntent;
public function isSuccess(): bool;
public function isFailure(): bool;
```

`value()` 读取 int-backed 枚举的 backing 值，string-backed 枚举会抛 `ResponseException`。`parse()` 校验业务码并推导 HTTP 状态与响应状态；`forIntent()` 额外校验业务码与响应意图是否匹配。`intent()` 返回 `ResponseIntent` 的分类结果，`isSuccess()` 与 `isFailure()` 均基于该结果。

业务码前缀 → HTTP 状态码、HTTP 状态码 → 响应意图的映射是纯函数关系，进程内只解析一次并缓存（见 `DefaultConfig` 同类做法）；非法前缀不写入缓存，缓存条目数因此有界，不会被异常输入撑大。

### ResponseConfig

```php
public static function fromArray(array $config = []): self;
```

校验默认配置并按整块替换语义合并：宿主给出的 `messages`、`default_message` 与 `exception` 节点整体覆盖包内默认值，其余顶层键按键覆盖。未知配置键、类型不符的字段与非法业务码枚举都在此处抛 `ResponseException`。

### ResponseContext

```php
public function __construct(string $locale = 'enums');
public static function fromArray(array $context = []): self;
```

请求级响应上下文，`locale` 表示语言包分组名而非语言集。常量 `DEFAULT_LOCALE` 提供默认值 `enums`。服务每次解析时从请求参数 `locale` 或请求头 `X-Response-Locale` 构造；两者均缺失时使用该默认值。

### DefaultConfig

```php
public static function all(): array;
public static function flush(): void;
```

包内默认配置来源，进程内只解析一次并缓存；返回的是只读快照，调用方修改返回值不会影响缓存内容。`flush()` 清除进程内缓存，供 Swoole/Workerman 等常驻进程在配置变更后调用。

### ExceptionConfig

```php
public static function fromArray(array $config, CodePolicy $codePolicy, array $defaults = []): self;
```

解析异常响应配置并预编译异常映射。`$codePolicy` 决定非法业务码是抛异常还是回落为 500。

### ExceptionMapping

```php
public static function fromArray(array $config, CodePolicy $codePolicy): self;
```

解析单条异常映射规则。`code` 必须是整数或 int-backed 枚举，string-backed 枚举在配置期即被拦下。

### ExceptionContext

```php
public function __construct(
    Code $code,
    string $message,
    array|object|bool|int|float|string|null $errors,
    array $headers,
    array $options
);
```

异常解析结果，供异常处理器渲染响应。

::: tip 签名书写约定
本页签名按类型短名书写：`Formatter` 指 `Initearth\ThinkResponse\contract\Formatter`，`ResponseFactory` 指 `Initearth\ThinkResponse\support\formatting\ResponseFactory`，`EnhancedEnum` 指上游 `Initearth\ThinkEnums\contract\EnhancedEnum`。
:::
