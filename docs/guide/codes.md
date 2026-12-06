---
description: 业务码格式、内置状态码枚举、自定义枚举与本地化描述。
---

# 业务码

## 码值格式

- 3 位码：直接使用 HTTP 状态码，如 `200`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，如 `401005`、`200101`

码值前三位决定 HTTP 状态与 `status` 字段：

| HTTP 状态 | 意图方法 | `status` |
| --- | --- | --- |
| 1xx / 2xx | `success()` | `success` |
| 3xx | `redirect()` | `success` |
| 4xx | `error()` | `error` |
| 5xx | `fail()` | `fail` |

默认 `strict` 策略下，意图与码值不匹配会抛 `ResponseException`。设置 `code_policy => coerce` 可归一化到意图默认码。

## 内置 HTTP 状态码

`think-enums` 内置 `Initearth\ThinkEnums\enums\HttpStatusCode`，可直接作为 `code` 传入，无需注册到 `enum`：

```php
use Initearth\ThinkEnums\enums\HttpStatusCode;

$this->response->success(null, '', HttpStatusCode::OK);
$this->response->error(null, '', HttpStatusCode::NOT_FOUND);
$this->response->fail(null, '', HttpStatusCode::SERVICE_UNAVAILABLE);
```

`HttpStatusCode` 是 `int` backed enum，枚举值就是 3 位 HTTP 状态码；它不是 6 位业务码。可通过 `EnumEnhance` 使用 `fromValue()`、`tryFromValue()` 以及 `isClientError()` 等分类方法。

## 自定义业务码

自定义业务码用 `int` backed enum 表示：

```php
enum ResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LOGIN_SUCCESS = 200101;
    case INVALID_TOKEN = 401005;

    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'LOGIN_SUCCESS' => '登录成功',
            'INVALID_TOKEN' => '登录已过期',
        ] : [];
    }
}
```

约束：

- 枚举必须是 `int` backed enum。
- 码值只能是 `100–599` 的 HTTP 状态码或 `100000–599999` 的 6 位业务码。
- 6 位码前三位必须是 `HttpStatusCode` 中受支持的状态码。
- `EnhancedEnum` / `EnumEnhance` 不是强制要求；需要自定义描述逻辑时可实现 `DescribedEnum`。

注册到配置：

```php
'enum' => [
    \App\Enums\ResponseCode::class,
    \App\Enums\JwtErrorCode::class,
],
```

调用时直接传枚举：

```php
$this->response->success(null, '', ResponseCode::LOGIN_SUCCESS);
$this->response->error(null, '', ResponseCode::INVALID_TOKEN);
```

## 本地化描述

业务码枚举注册后，`message` 留空即可按业务码查找对应 case，并从当前语言集读取描述。

语言包文件位于项目根目录 `lang/<语言集>/<locale>.php`，`locale` 默认为 `enums`：

```php
<?php

return [
    'App\Enums\ResponseCode' => [
        'LOGIN_SUCCESS' => '登录成功',
        'LOGIN_ERROR'   => '登录失败',
    ],
    // 短类名可作为兜底，完整类名优先
    'ResponseCode' => [
        'LOGIN_SUCCESS' => '登录成功',
    ],
];
```

类名与 case 名均大小写不敏感。枚举也可以通过 `defaultMessages()` 内置默认文案，语言包命中时优先使用语言包。若只剩 case 名格式化结果（如 `Login Success`），视为未配置描述。

消息优先级：

1. 显式传入的 `message`
2. 业务码枚举标签（语言包 / 枚举自带文案）
3. `messages` 配置
4. 枚举描述
5. HTTP 状态标签 / 内置 HTTP 描述
6. `default_message`

该机制只决定 `message` 字段；`data`、`error` 中枚举实例的输出方式由 `enum_output` 控制。

## 下一步

- [数据格式化](./formatting.md)
- [配置参考](./configuration.md)
