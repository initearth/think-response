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

自 think-enums 1.3 起，`HttpStatusCode` 内置常用状态码的中文文案（`HttpStatusCode::MESSAGES`）。业务码落在 2xx–5xx 且未配置任何文案时，提示语直接取该内置文案，例如 `404001` 得到「请求的资源不存在」；需要其它语言时在语言包中按 case 名覆盖即可。

## 内置业务码

`Initearth\ThinkResponse\enums\ResponseCode` 提供开箱即用的基础业务码，无需先建枚举文件即可直接使用：

```php
use Initearth\ThinkResponse\enums\ResponseCode;

$this->response->success($data, '', ResponseCode::SUCCESS);
$this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
$this->response->fail(null, '', ResponseCode::SERVER_ERROR);
```

码值分布：

| 分组 | 成员 |
| --- | --- |
| 2xx 成功 | `SUCCESS`(200000) / `CREATED`(201000) / `ACCEPTED`(202000) |
| 4xx 客户端错误 | `BAD_REQUEST`(400000) / `PARAM_ERROR`(400001) / `UNAUTHORIZED`(401000) / `TOKEN_INVALID`(401001) / `TOKEN_EXPIRED`(401002) / `FORBIDDEN`(403000) / `NOT_FOUND`(404000) / `METHOD_NOT_ALLOWED`(405000) / `CONFLICT`(409000) / `UNSUPPORTED_MEDIA_TYPE`(415000) / `VALIDATION_FAILED`(422000) / `TOO_MANY_REQUESTS`(429000) |
| 5xx 服务端错误 | `SERVER_ERROR`(500000) / `BAD_GATEWAY`(502000) / `SERVICE_UNAVAILABLE`(503000) / `GATEWAY_TIMEOUT`(504000) |

内置枚举自带中文文案。把本枚举登记到配置的 `enum` 列表后，`message` 留空即可得到对应提示语；未登记时提示语回落到 `default_message`。

```php
'enum' => [
    \Initearth\ThinkResponse\enums\ResponseCode::class,
],
```

## 自定义业务码

自定义业务码用 `int` backed enum 表示。建议与内置枚举区分命名（如 `App\Enums\BizCode`），避免与 `Initearth\ThinkResponse\enums\ResponseCode` 同名混淆：

```php
enum BizCode: int implements EnhancedEnum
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
    \App\Enums\BizCode::class,
    \App\Enums\JwtErrorCode::class,
],
```

调用时直接传枚举：

```php
$this->response->success(null, '', BizCode::LOGIN_SUCCESS);
$this->response->error(null, '', BizCode::INVALID_TOKEN);
```

## 本地化描述

业务码枚举注册后，`message` 留空即可按业务码查找对应 case，并从当前语言集读取描述。

语言包文件位于项目根目录 `lang/<语言集>/<locale>.php`，`locale` 由请求级 `ResponseContext` 提供，默认为 `enums`：

```php
<?php

return [
    'App\Enums\BizCode' => [
        'LOGIN_SUCCESS' => '登录成功',
        'LOGIN_ERROR'   => '登录失败',
    ],
    // 短类名可作为兜底，完整类名优先
    'BizCode' => [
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

读取枚举文案时，语言包缺失、枚举未提供文案或文案读取抛出异常，都按「未命中」处理并继续回退，不会中断响应渲染。

::: tip 1xx 业务码
1xx 是协议级状态码（如 `100 Continue`），不承载业务语义，因此不作为提示语来源。1xx 业务码的 `message` 直接回落到 `default_message`，不会出现「继续」这类协议层描述。
:::

## 下一步

- [数据格式化](./formatting.md)
- [配置参考](./configuration.md)
