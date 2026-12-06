# think-response 使用指南

本文收纳详细使用说明，README 只保留快速上手与入口。

## 目录

- [业务码](#业务码)
  - [think-enums 内置业务码](#think-enums-内置业务码)
  - [自定义业务码](#自定义业务码)
  - [本地化业务码描述](#本地化业务码描述)
- [数据格式化](#数据格式化)
- [异常处理](#异常处理)
- [自定义格式化](#自定义格式化)
- [常见问题](#常见问题)

## 业务码

- 3 位码：直接使用 HTTP 状态码，如 `200`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，如 `401005`、`200101`

### think-enums 内置业务码

`think-enums` 内置 `Initearth\ThinkEnums\enums\HttpStatusCode`，覆盖 Symfony HttpFoundation 定义的常用 HTTP 状态码（100–511）。它可直接作为 `code` 传入各响应入口，无需自定义，也无需注册到 `enum`：

```php
use Initearth\ThinkEnums\enums\HttpStatusCode;

$this->response->success(null, '', HttpStatusCode::OK);
$this->response->error(null, '', HttpStatusCode::NOT_FOUND);
$this->response->fail(null, '', HttpStatusCode::SERVICE_UNAVAILABLE);
$this->response->html('', [], HttpStatusCode::SERVICE_UNAVAILABLE);
```

`HttpStatusCode` 是 `int` backed enum，枚举值就是 3 位 HTTP 状态码；它不是 6 位业务码，6 位业务码仍需按下一节自定义。通过 `EnumEnhance` 它提供 `values()`、`hasValue()`、`tryFromValue()`、`fromValue()` 等解析能力，并自带 `statusClass()`、`isSuccess()`、`isRedirect()`、`isClientError()`、`isServerError()` 分类方法：

```php
HttpStatusCode::NOT_FOUND->isClientError(); // true
HttpStatusCode::fromValue(503);             // HttpStatusCode::SERVICE_UNAVAILABLE
```

内置枚举本身不内置文案；`message` 留空时，think-response 会先查语言包中的 `HttpStatusCode` 覆盖，再使用内置 HTTP 描述，最后回退到 `default_message`。

### 自定义业务码

自定义业务码用 `int` 型 backed enum 表示。推荐实现 `EnhancedEnum` 并使用 `EnumEnhance`，以获得按值查 case、内置文案和本地化标签能力：

```php
namespace App\Enums;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

enum ResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LOGIN_SUCCESS = 200101;
    case INVALID_TOKEN = 401005;
    case ORDER_MISSING = 404002;
    case SERVER_BUSY   = 503001;

    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'LOGIN_SUCCESS' => '登录成功',
            'INVALID_TOKEN' => '登录已过期',
            'ORDER_MISSING' => '订单不存在',
            'SERVER_BUSY'   => '服务繁忙',
        ] : [];
    }
}
```

约束：

- 枚举必须是 `int` backed enum；字符串 backed enum 与普通 enum 会被配置校验拒绝。
- 码值只能是 `100–599` 的 HTTP 状态码，或 `100000–599999` 的 6 位业务码；6 位码前三位必须是受支持的 HTTP 状态码。
- 码值前三位决定 HTTP 状态：1xx/2xx 用于 `success()`，3xx 用于 `redirect()`，4xx 用于 `error()`，5xx 用于 `fail()`。默认 `strict` 策略下意图不匹配会抛 `ResponseException`。
- `EnhancedEnum` / `EnumEnhance` 不是强制要求；普通 `int` backed enum 也能按值匹配，但内置文案与标签能力需要自行实现。需要自定义描述逻辑时可实现 `Initearth\ThinkResponse\contract\DescribedEnum`。

注册到 `config/think_response.php`：

```php
'enum' => [
    \App\Enums\ResponseCode::class,
    // 多个枚举按顺序查找
    \App\Enums\JwtErrorCode::class,
],
```

调用时直接传枚举：

```php
use App\Enums\ResponseCode;

$this->response->success(null, '', ResponseCode::LOGIN_SUCCESS);
$this->response->error(null, '', ResponseCode::INVALID_TOKEN);
```

显式传入的 `message` 优先级最高；留空时按本地化业务码描述小节的顺序回退。

注意上游 `think-enums` 新版的 FQCN：`contract\EnhancedEnum`、`support\EnumEnhance`、`enums\HttpStatusCode`、`i18n\EnumI18n`。

### 本地化业务码描述

业务码枚举注册到 `enum` 后，调用时把 `message` 留空即可按业务码查找对应枚举 case，并从当前语言集读取本地化描述。

语言包文件位于项目根目录 `lang/<语言集>/<locale>.php`。`locale` 默认为 `enums`，语言集跟随 ThinkPHP 的 `Lang`（如 `zh-cn`），所以默认文件是 `lang/zh-cn/enums.php`：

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

键名为枚举类名（完整类名或短类名）到 `case name => 文案` 的映射；类名与 case 名均大小写不敏感。枚举也可以通过 `EnhancedEnum::defaultMessages()` 内置默认文案，语言包命中时优先使用语言包。若只剩 case 名格式化结果（如 `Login Success`），视为未配置描述，不参与消息回退。

修改为其他分组时，把配置 `locale` 设为对应文件名即可，例如 `'locale' => 'api_messages'` 会读取 `lang/zh-cn/api_messages.php`。

消息优先级为：显式传入的 `message` → 业务码枚举标签（语言包 / 枚举自带文案）→ `messages` 配置 → 枚举描述 → HTTP 状态标签 / 内置 HTTP 描述 → `default_message`。该机制只决定 `message` 字段；`data`、`error` 中枚举实例的输出方式由 `enum_output` 控制。

## 数据格式化

`Formatter` 递归处理 `Arrayable`、`JsonSerializable`、带 `toArray()` 的对象及嵌套数组，最大深度 64。空数据输出 `{}`。分页数据固定输出为 `data.data` 与 `data.meta.pagination`。

顶层结构始终只有 `status`、`code`、`message`、`data`、`error` 五个字段。

## 异常处理

内置处理器默认关闭（`exception.enable => false`），安装不会接管 `think\exception\Handle`。显式开启后服务接管默认处理器，并通过 `json_mode` 决定哪些请求返回 JSON：

- `negotiate`（默认）：`Accept` 含 JSON 媒体类型、AJAX 或 JSON 请求体
- `always`：所有请求
- `never`：交还框架默认处理器

异常映射按继承距离匹配，距离按异常类缓存：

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

`expose = true` 时用异常自身消息覆盖配置消息；未匹配异常只有在 `debug` 生效时才暴露原始消息。响应中不再附带调用栈或文件行号，详细异常信息交给框架日志。

实现 `ResponsiveException` 的异常优先提供业务码与消息：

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

## 自定义格式化

容器绑定 `Formatter` 契约即可替换默认实现：

```php
use Initearth\ThinkResponse\contract\Formatter;

$this->app->bind(Formatter::class, \App\Support\ApiFormatter::class);
```

契约只有两个方法：`format(Code $code, string $message, mixed $data = null, mixed $errors = null): array` 与 `paginate(Paginator $paginator): array`。`ArrayFormatter` 继承该契约，便于其他包复用。

## 常见问题

**安装后异常没有变成统一 JSON？**
异常响应默认关闭。发布配置并设置 `exception.enable => true`；`negotiate` 模式仅对 JSON/AJAX 请求生效，可改用 `always` 验证。

**不发布配置能用吗？**
可以。包内 `src/config.php` 提供完整默认配置，`extra.think.config` 只负责可选发布。

**`html()` 提示模板不存在？**
相对模板从 `template_path` 解析，留空时从包内 `resources` 解析；传绝对路径可绕过该规则。模板文件需保持 `.html` 后缀。

**如何替换默认格式化或响应实现？**
绑定 `Formatter` / `ArrayFormatter` 契约即可；`Response` 与 `ResponseFactory` 也可在容器中重绑。不要直接修改包内文件。

**ThinkPHP 8.1 的对象参数为什么没有自动实例化？**
TP8.1 中对象参数默认为 `null` 且不会自动实例化，需在调用方判空或通过容器 `make()` 获取。
