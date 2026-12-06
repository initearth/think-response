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

返回 `null` 表示没有可用标签。默认实现 `EnumLabelerAdapter` 会过滤掉纯 case 名格式化回退。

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
| `ExceptionJsonMode` | `NEGOTIATE` / `ALWAYS` / `NEVER` | 异常响应协商方式 |
| `ResponseIntent` | `SUCCESS` / `REDIRECT` / `ERROR` / `FAIL` | 响应意图 |
| `ResponseStatus` | `SUCCESS` / `ERROR` / `FAIL` | 响应状态 |

`CodePolicy::fromStrict(bool $strict)` 可将布尔值转换为策略枚举。

## 值对象

`Initearth\ThinkResponse\value` 下的类型均为 `final readonly`：

| 类型 | 说明 |
| --- | --- |
| `Code` | 业务码、HTTP 状态与响应状态的解析结果 |
| `ResponseConfig` | 校验后的完整配置 |
| `ExceptionConfig` | 异常响应配置 |
| `ExceptionMapping` | 单条异常映射规则 |
| `ExceptionContext` | 异常解析结果 |

这些类型不依赖 ThinkPHP 容器，可在单元测试中独立构造。
