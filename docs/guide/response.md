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

`$code` 只决定 HTTP 状态：支持 3 位状态码、6 位业务码与 `int` backed enum，默认 `strict` 策略下非法码会抛 `ResponseException`。

## 跳转页入口

`$this->response->jumpSuccess()` / `jumpError()` 用于传统的页面跳转提示，不是 JSON 结构：

```php
public function jumpSuccess(string $message = '操作成功', ?string $url = null, int $wait = 3, array $headers = [], array $options = []): ViewResponse;
public function jumpError(string $message = '操作失败', ?string $url = null, int $wait = 3, array $headers = [], array $options = []): ViewResponse;
```

```php
$this->response->jumpSuccess('保存成功', '/users/1');
$this->response->jumpError('操作失败');          // 3 秒后 history.back()
$this->response->jumpError('操作失败', '', 0);   // 只显示提示
```

内置模板在 `src/tpl/dispatch_jump.html`；宿主 `template_path` 目录下若存在同名 `dispatch_jump.html` 则优先使用。成功且未传 `$url` 时取同源 `Referer`，失败且未传 `$url` 时返回上一页；显式传 `''` 表示不跳转。非 http/https 协议、协议相对地址与控制字符会被丢弃，`wait` 为 0 时立即执行。

方法返回 `ViewResponse`，控制器需要 `return` 该响应；不会像 think-jump 那样抛 `HttpResponseException` 中断后续代码。模板渲染会合并宿主 `config/view.php` 的视图配置（视图目录名、模板后缀、编译缓存等），只有 `view_path` 由本包决定；模板引擎实例在进程内复用，多次渲染不会重复构建。

## 下一步

- [业务码](./codes.md) — 了解码值规则与意图校验
- [数据格式化](./formatting.md) — 了解数据、枚举与分页的处理
