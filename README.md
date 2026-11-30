# think-response

为 ThinkPHP 8 API 提供统一响应结构、业务码规范、异常响应和 HTML 跳转能力。可与 `initearth/think-jwt` 直接集成，形成一致的认证失败响应。

## 特性

- 固定五字段响应：`status`、`code`、`message`、`data`、`error`
- 支持 3 位 HTTP 状态码与 6 位业务码，业务码前三位自动映射 HTTP 状态
- `code` 支持 `int` 与 `BackedEnum`，非法码可降级或抛异常
- 支持 `Formatter`、`JumpRenderer` 容器替换
- 支持模型、集合、数组、分页数据的统一格式化
- 支持字段隐藏、字段别名和点路径别名
- 支持业务码枚举与多语言消息
- 内置统一异常处理器，支持异常映射与 `ResponsiveException` 契约
- 内置 HTML 模板跳转，Ajax/JSON 请求仍返回统一结构
- 兼容 ThinkPHP 8 Facade 与服务自动发现

## 环境

- PHP `>= 8.4`
- ThinkPHP `^8.1`
- `initearth/think-enum ^1.0`
- `topthink/think-view ^2.0`

## 安装

```bash
composer require initearth/think-response
```

发布配置（可选）：

```bash
php think vendor:publish
```

会发布 `config/response.php`。本地开发通过 `../think-enum` 的 Composer path 仓库接入稳定版 `think-enum v1.0`；Composer 不会继承依赖包声明的 `repositories`，该配置仅用于本地开发。

## 响应结构

默认结构：

```json
{
  "status": "success",
  "code": 200000,
  "message": "操作成功",
  "data": {
    "id": 1,
    "nickname": "admin"
  },
  "error": {}
}
```

字段说明：

| 字段 | 说明 |
| --- | --- |
| `status` | `success`、`error`、`fail` |
| `code` | 业务码；6 位码前三位代表 HTTP 状态码 |
| `message` | 对外提示信息 |
| `data` | 业务数据；空数据输出 `{}` |
| `error` | 错误详情；空错误输出 `{}` |

`status` 由业务码前三位推导：

| HTTP 前缀 | status |
| --- | --- |
| `2xx` | `success` |
| `4xx` | `error` |
| `5xx` | `fail` |

## 快速开始

```php
use Initearth\ThinkResponse\Facade\Response;

class UserController
{
    public function index()
    {
        return Response::success(User::select(), '获取成功', 200000);
    }

    public function save()
    {
        return Response::created(['id' => 1], '创建成功', '/users/1');
    }

    public function remove()
    {
        return Response::fail('删除失败', 500001);
    }
}
```

辅助函数：

```php
json_success($data, $message, $code, $headers, $options);
json_fail($message, $code, $errors, $headers, $options);
```

## 常用方法

```php
Response::json($data, $code, $headers, $options);

Response::success($data, $message, $code, $headers, $options);
Response::ok($message, $code);
Response::localize($code);
Response::created($data, $message, $location);
Response::accepted($data, $message, $location);
Response::noContent();

Response::fail($message, $code, $errors, $headers, $options);
Response::errorBadRequest($message, $errors);
Response::errorUnauthorized($message, $errors);
Response::errorForbidden($message, $errors);
Response::errorNotFound($message, $errors);
Response::errorMethodNotAllowed($message, $errors);
Response::errorInternal($message, $errors);
```

说明：

- `Response::json()` 返回原始 JSON，不套用五字段结构。
- `Response::noContent()` 返回 HTTP `204` 空响应体；签名中的 `$message` 不输出。
- `created()` / `accepted()` 会自动写入 `Location` 响应头，除非调用方已显式提供。
- `localize($code)` 等价于 `ok('', $code)`，适合只传业务码、由语言包解析消息的场景。

## 业务码规范

本项目支持两类码：

- 3 位码：直接使用标准 HTTP 状态码，例如 `200`、`401`、`422`。
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，例如 `401005`。

6 位码前三位必须是受支持的 HTTP 状态码；非法码默认降级为 `500`，开启 `strict_code` 时抛 `InvalidArgumentException`。`0` 不是合法成功码。

建议分段：

| 编号范围 | 用途 |
| --- | --- |
| `000`~`099` | 通用成功/失败 |
| `100`~`199` | 用户、认证、权限 |
| `200`~`299` | 参数、资源、表单 |
| `300`~`399` | 订单、支付、业务流程 |
| `400`~`499` | 第三方服务、集成调用 |
| `500`~`599` | 系统异常、依赖故障 |
| `900`~`999` | 保留、未知错误 |

业务码发布后不要复用或改变含义。客户端应始终以 `status + code` 判断结果，不要依赖消息文本。

### 枚举与消息

推荐集中定义业务码：

```php
namespace App\Enums;

use Initearth\enum\think\support\traits\EnumEnhance;

enum ResponseCode: int
{
    use EnumEnhance;

    case LoginSuccess = 200101;
    case LoginError   = 500102;
}
```

注册到 `config/response.php`：

```php
'enum' => [
    \App\Enums\ResponseCode::class,
    \think\Enums\JwtErrorCode::class,
],
```

`enum` 支持单个枚举类名或枚举类名数组。多个枚举按顺序查找消息，首个命中的生效。

消息查找优先级：

1. 方法显式传入的 `message`
2. 语言包中的消息
3. `config/response.php` 的 `messages`
4. 内置 HTTP 状态码中文描述

语言包键名：

```php
// app/lang/zh-cn/enums.php
use App\Enums\ResponseCode;

return [
    strtolower(ResponseCode::class . '.200101') => '登录成功',
    strtolower(ResponseCode::class . '.500102') => '登录失败',
];
```

### HTTP 状态码策略

默认 HTTP 状态码取业务码前三位：

```php
'error_code' => false, // 严格模式：按业务码前三位
'error_code' => 200,   // 所有失败响应返回 HTTP 200
'error_code' => 500,   // 所有失败响应返回 HTTP 500
```

无论 HTTP 状态如何配置，响应体的 `status` 与 `code` 始终按业务码生成。

## 分页

```php
return Response::success(User::paginate(15));
```

分页数据位于 `data` 中：

```json
{
  "status": "success",
  "code": 200000,
  "message": "操作成功",
  "data": {
    "data": [
      {"id": 1, "nickname": "admin"}
    ],
    "meta": {
      "pagination": {
        "count": 1,
        "per_page": 15,
        "current_page": 1,
        "last_page": 3,
        "total": 31,
        "total_pages": 3,
        "has_more": true,
        "links": {
          "previous": null,
          "next": "/users?page=2"
        }
      }
    }
  },
  "error": {}
}
```

`paginate_key` 可用于修改列表字段名，默认 `data`。修改后需同步调整 `fields` 中的点路径。

### layui table 适配

```js
table.render({
  elem: '#userTable',
  url: '/users',
  parseData: function (res) {
    var pagination =
      (res.data && res.data.meta && res.data.meta.pagination) || {};

    return {
      code: res.status === 'success' ? 0 : (res.code || 1),
      msg: res.message || '',
      count: pagination.total ?? pagination.count ?? 0,
      data: (res.data && res.data.data) || []
    };
  }
});
```

## 字段配置

```php
'fields' => [
    'message'   => ['show' => true, 'alias' => 'msg'],
    'error'     => ['show' => false],
    'data.data' => ['show' => true, 'alias' => 'data.list'],
],
```

字段别名支持点路径。修改顶层字段别名时，嵌套字段的点路径需同步修改。配置别名时基于原始 payload 一次性改写，支持字段互换。

## 异常处理

内置异常处理器会在以下情况返回统一 JSON：

- `Accept` 包含 `json`
- AJAX 请求
- JSON 请求体

设置 `exception.always = true` 可让所有请求都返回 JSON 异常响应。

### 自动接管

应用未绑定自定义 `think\exception\Handle` 时，服务提供者会自动接管默认异常处理器。

已有自定义异常处理器时，可继承本包处理器：

```php
namespace app;

use Initearth\ThinkResponse\Exception\Handle as ResponseHandle;

class ExceptionHandle extends ResponseHandle
{
}
```

也可设置 `exception.override = true` 强制替换，但应用自身异常处理器会失效。

### 异常映射

```php
'exception' => [
    'map' => [
        \think\exception\ValidateException::class => [
            'code'    => 422001,
            'message' => '验证失败',
            'expose'  => true,
        ],
        \app\exception\BusinessException::class => [
            'code'    => 400001,
            'message' => '业务处理失败',
            'expose'  => false,
            'error'   => null,
            'headers' => [],
            'options' => [],
        ],
    ],
],
```

`expose = true` 时，异常自身消息会覆盖配置中的 `message`。

### ResponsiveException

实现 `Initearth\ThinkResponse\Contracts\ResponsiveException` 的异常会优先由异常处理器读取：

```php
interface ResponsiveException
{
    public function responseCode(): int;

    public function responseMessage(): ?string;
}
```

这样第三方包可以定义自己的异常与业务码，无需在 `exception.map` 中逐条配置。

## HTML 跳转

控制器中引入 trait：

```php
use Initearth\ThinkResponse\Concerns\WithJump;

class BaseController
{
    use WithJump;
}
```

使用：

```php
return $this->html([
    'message' => '登录成功',
    'data'    => $user,
    'code'    => 200101,
    'url'     => 'index/index',
    'wait'    => 2,
]);

return $this->redirect('/admin/index/index');
```

也可通过 Facade 调用：

```php
use Initearth\ThinkResponse\Facade\Response;

Response::html([
    'message' => '登录失败',
    'code'    => 401005,
    'url'     => 'login/index',
]);

Response::redirect('/admin/index/index');
```

`Response::html()` 支持键：`message`、`data`、`code`、`errors`、`url`、`back`、`wait`、`headers`、`options`。

模板变量：

| 变量 | 说明 |
| --- | --- |
| `$response` | 标准响应数组 |
| `$response.status` | `success`、`error`、`fail` |
| `$response.code` | 业务码 |
| `$response.message` | 已 HTML 转义的提示信息 |
| `$response.data` | 原始数据 |
| `$response.error` | 错误详情 |
| `$meta.jump.url` | 已 HTML 转义的跳转地址 |
| `$meta.jump.urlJson` | 已 JSON 编码的跳转地址，供 JS 使用 |
| `$meta.jump.wait` | 等待秒数 |
| `$meta.jump.back` | 是否返回上一页 |

跳转配置：

```php
'jump' => [
    'success_tmpl'           => null,
    'error_tmpl'             => null,
    'default_url'            => '/',
    'allowed_referer_hosts'  => [],
    'allowed_redirect_hosts' => [],
    'wait'                   => 3,
    'auto'                   => false,
],
```

`allowed_redirect_hosts` 非空时，显式外部跳转仅允许列表中的域名；相对地址和同源地址始终允许。`redirect()` 的 `safe = false` 会跳过域名白名单，但仍过滤危险 scheme 与换行符。

## 与 think-jwt 集成

`think-response` 不依赖 `think-jwt`。认证语义由 `think-jwt` 定义，响应外壳与消息解析由本包统一处理：

- `JwtException` 实现 `ResponsiveException`
- Token 类错误统一返回 HTTP `401`
- 权限不足由应用层返回 HTTP `403`
- 对外 `code` 统一使用 6 位业务码
- 消息由 `JwtErrorCode` 维护，不暴露 JWT 库原始异常

业务码表：

| 业务码 | HTTP | status | 含义 |
| --- | --- | --- | --- |
| `200000` | 200 | success | 通用成功 |
| `200100` | 200 | success | 令牌签发成功 |
| `200102` | 200 | success | 令牌刷新成功 |
| `200103` | 200 | success | 令牌注销成功 |
| `401001` | 401 | error | 令牌格式异常 |
| `401002` | 401 | error | 签名无效 |
| `401003` | 401 | error | 令牌尚未生效 |
| `401004` | 401 | error | 载荷缺少必要字段 |
| `401005` | 401 | error | 未提供令牌 |
| `401006` | 401 | error | 令牌需要刷新 |
| `401007` | 401 | error | 令牌已过期 |
| `401008` | 401 | error | 令牌已注销 |
| `401009` | 401 | error | 令牌算法或声明不被接受 |
| `403001` | 403 | error | 已认证但无权限 |
| `500100` | 500 | fail | 令牌签发失败 |
| `500101` | 500 | fail | 未配置 JWT 密钥 |
| `500102` | 500 | fail | JWT 服务端配置异常 |
| `500103` | 500 | fail | 认证处理异常 |

异常处理器已启用时，中间件可直接抛出异常：

```php
use think\Exception\JwtException;

try {
    $payload = Jwt::Parse(Jwt::getClientToken(), 1);
} catch (JwtException $e) {
    throw $e;
}
```

未启用时手动转换：

```php
use Initearth\ThinkResponse\Facade\Response;
use think\exception\HttpResponseException;

throw new HttpResponseException(Response::fail('', $e->responseCode()));
```

## 前端 request 对接约定

后端同时返回 HTTP 状态码和统一响应体，前端应遵守以下约定：

1. 业务结果以响应体 `status` 与 `code` 为准，不只看 HTTP 状态。
2. 默认 HTTP `2xx` 表示传输成功；`4xx` / `5xx` 会进入前端 request 的 reject 分支，需在响应错误拦截器中读取 `error.response.data`。
3. `4010xx` 表示认证失败，可用于触发刷新令牌或跳转登录；`403001` 表示权限不足。
4. 成功响应直接取 `data`；失败响应展示 `message`，需要详情时读取 `error`。

建议前端统一归一化：

```js
function normalizeResponse(response) {
  var body = response && response.data ? response.data : response;

  if (!body || typeof body.status !== 'string') {
    return { ok: true, code: 0, message: '', data: body, error: {} };
  }

  return {
    ok: body.status === 'success',
    code: body.code,
    message: body.message || '',
    data: body.data || {},
    error: body.error || {}
  };
}
```

## 配置项

| 配置 | 默认值 | 说明 |
| --- | --- | --- |
| `error_code` | `false` | 失败响应 HTTP 状态策略：`false` / `200` / `500` |
| `enum` | `null` | 业务码枚举类名或类名数组 |
| `locale` | `enums` | 语言包分组名 |
| `strict_code` | `false` | 非法业务码是否抛异常 |
| `fields` | 见配置文件 | 字段显示与别名 |
| `paginate_key` | `data` | 分页列表字段名 |
| `messages` | `[]` | 业务码对应消息 |
| `default_message` | 成功/失败中文 | 兜底消息 |
| `exception` | 见配置文件 | 异常处理器配置 |
| `jump` | 见配置文件 | HTML 跳转配置 |

## 开发

```bash
composer test
composer test:coverage
composer analyse
composer cs-check
composer cs-fix
```

`test:coverage` 需要安装 `pcov` 或 Xdebug。

## 许可

Apache-2.0
