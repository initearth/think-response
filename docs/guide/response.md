---
description: 统一响应结构的五个字段、四个意图入口、原始数据入口与状态码语义。
---

# 响应结构

## 固定五字段

所有 JSON 响应的顶层结构固定为：

```json
{
  "status": "success",
  "code": 200000,
  "message": "操作成功",
  "data": { "id": 1 },
  "error": {}
}
```

| 字段 | 说明 |
| --- | --- |
| `status` | `success`、`error`、`fail` |
| `code` | 业务码（int） |
| `message` | 对外提示信息 |
| `data` | 业务数据；空数据输出 `{}` |
| `error` | 错误详情；空错误输出 `{}` |

`status` 由业务码推导：1xx/2xx/3xx 为 `success`，4xx 为 `error`，5xx 为 `fail`。HTTP 状态为 204/205 时响应体为空。

## 四个意图入口

四个方法的参数顺序一致：`(mixed $payload, string $message, BackedEnum|int $code, array $headers, array $options)`。

```php
public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;
public function redirect(mixed $data = null, string $message = '', BackedEnum|int $code = 302, array $headers = [], array $options = []): JsonResponse;
public function error(mixed $errors = null, string $message = '', BackedEnum|int $code = 400, array $headers = [], array $options = []): JsonResponse;
public function fail(mixed $errors = null, string $message = '', BackedEnum|int $code = 500, array $headers = [], array $options = []): JsonResponse;
```

```php
$this->response->success(User::select(), '获取成功', 200000);
$this->response->redirect(['url' => '/users/1'], '已迁移', 302, ['Location' => '/users/1']);
$this->response->error(['email' => ['邮箱格式不正确']], '验证失败', 422001);
$this->response->fail(null, '删除失败', 500001);
```

## 原始数据入口

第三方回调等场景要求响应体就是原始负载，此时用 `json()`，不经过 `Formatter`，不套用五字段结构：

```php
public function json(mixed $data = null, BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;
```

```php
$this->response->json(['ticket' => 'wx123']);          // {"ticket":"wx123"}
$this->response->json(['ok' => true], 202, ['X-Sign' => 'abc']);
```

`$code` 只决定 HTTP 状态，规则与 `html()` 相同：支持 3 位状态码、6 位业务码与 `int` backed enum，默认 `strict` 策略下非法码会抛 `ResponseException`。

## HTML 模板入口

`html()` 使用 `think-view` 渲染模板，不套用五字段结构：

```php
public function html(string $template = '', array $vars = [], BackedEnum|int $code = 200, array $headers = [], array $options = []): ViewResponse;
```

```php
$this->response->html('maintenance', ['message' => '维护中'], 503, ['Retry-After' => '3600']);
$this->response->html('', ['title' => '通知', 'message' => '升级中']);
```

`$template` 为相对模板名（可省略 `.html` 后缀）时从 `template_path` 解析，留空时使用包内置模板；为绝对路径时直接使用。

模板渲染会合并宿主 `config/view.php` 的视图配置（视图目录名、模板后缀、模板编译缓存等），只有 `view_path` 由本包决定：配置了 `template_path` 时使用该目录，留空时使用包内置 `resources`，避免宿主 `view_path` 遮蔽内置模板。模板引擎实例在进程内复用，多次渲染不会重复构建。

## 下一步

- [业务码](./codes.md) — 了解码值规则与意图校验
- [数据格式化](./formatting.md) — 了解数据、枚举与分页的处理
