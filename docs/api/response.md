---
description: Response 服务的公开方法、参数与返回类型。
---

# Response

`Initearth\ThinkResponse\Response` 是核心响应服务，可通过构造函数注入或 Facade 使用。

## 构造函数

```php
public function __construct(
    public private(set) Formatter $formatter,
    private readonly ResponseFactory $responses,
    private readonly ResponseConfig $config
)
```

服务由容器自动解析。手动构造时建议通过 `ResponseFactory` 与 `ResponseConfig` 完成，避免直接 new。

`Formatter` 指 `Initearth\ThinkResponse\contract\Formatter`，`ResponseFactory` 指 `Initearth\ThinkResponse\support\formatting\ResponseFactory`。

## 意图方法

```php
public function success(
    mixed $data = null,
    string $message = '',
    BackedEnum|int $code = 200,
    array $headers = [],
    array $options = []
): JsonResponse;

public function redirect(
    mixed $data = null,
    string $message = '',
    BackedEnum|int $code = 302,
    array $headers = [],
    array $options = []
): JsonResponse;

public function error(
    mixed $errors = null,
    string $message = '',
    BackedEnum|int $code = 400,
    array $headers = [],
    array $options = []
): JsonResponse;

public function fail(
    mixed $errors = null,
    string $message = '',
    BackedEnum|int $code = 500,
    array $headers = [],
    array $options = []
): JsonResponse;
```

四个方法参数顺序一致，返回 `Initearth\ThinkResponse\http\JsonResponse`。`$code` 支持 `int` 与 `int` backed enum；默认 `strict` 策略下与意图不匹配会抛 `ResponseException`。

## 原始数据

```php
public function json(mixed $data = null, BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;
```

直接把 `$data` 编码为 JSON 响应体，不经过 `Formatter`，因此没有 `status`、`code`、`message`、`data`、`error` 五字段。`$code` 与 HTML 入口一致：支持 `int` 与 `int` backed enum，6 位业务码取其 HTTP 状态部分，默认 `strict` 策略下非法码会抛 `ResponseException`。适用于第三方回调等必须使用原始负载的场景。

## 跳转页入口

```php
public function jumpSuccess(string $message = '操作成功', ?string $url = null, int $wait = 3, array $headers = [], array $options = []): View;
public function jumpError(string $message = '操作失败', ?string $url = null, int $wait = 3, array $headers = [], array $options = []): View;
```

返回 `think\response\View`，渲染内置 `src/tpl/dispatch_jump.html`（宿主配置了 `template_path` 且该目录存在 `dispatch_jump.html` 时优先使用宿主模板）。模板变量为 `code`（1 成功 / 0 失败）、`msg`、`url`、`wait`、`back`、`hint` 与 `jump`。

`$url` 为 `null` 时：成功入口优先使用同源 `Referer`，无可用 `Referer` 则不跳转；失败入口不跳转并调用 `history.back()`。`$url` 传空字符串表示只显示提示。`$wait` 小于 0 时按 0 处理。危险协议、协议相对地址、控制字符会被过滤为“不跳转”；同源 `Referer` 还要求协议、主机与端口一致。

## JsonResponse

`Initearth\ThinkResponse\http\JsonResponse` 是四个意图方法与 `json()` 的返回类型：

```php
public function __construct(Cookie $cookie, mixed $payload, int $code = 200);
public function getContent(): string;
```

`Cookie` 指 `think\Cookie`。

## 状态码与响应体

HTTP 状态码为 204/205 时，`JsonResponse::getContent()` 返回空字符串，即使内容已被缓存或后续调用 `code(204)` 修改状态码。

## 公开属性

`formatter` 使用 PHP 8.4 的 `private(set)`，外部只读：

```php
$formatter = $response->formatter; // 允许
$response->formatter = $other;    // 禁止
```

## 下一步

- [契约与类型](./types.md)
- [响应结构](../guide/response.md)
