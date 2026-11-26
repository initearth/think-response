# think-response

为 ThinkPHP 8 API 项目提供规范统一的响应数据结构。

## 特性

- 固定响应字段：`status`、`code`、`message`、`data`、`error`
- 成功、失败、异常响应格式统一
- `code` 支持 `int` 与 `BackedEnum` 业务码，非法码可配置降级或抛异常
- 业务码自动映射 HTTP 状态码，支持严格模式与固定 200/500 模式
- 支持模型、集合、数组、分页数据，分页包含 `total_pages` 与 `links`
- 支持字段隐藏、字段别名（例如 `message` 改为 `msg`、分页内层 `data.data` 改为 `data.list`）
- 支持按业务码枚举类查找多语言消息
- 基于 `initearth/think-enum` 的 `HttpStatusCode` 枚举管理 HTTP 状态码，支持语言包覆盖状态描述
- 内置统一异常处理，可自动接管 ThinkPHP 默认异常处理器
- 可选的 HTML 模板跳转：Ajax/JSON 仍返回统一结构，HTML 使用 think-view 模板
- 兼容 ThinkPHP 8 的 Facade 与服务自动发现

## 环境

- PHP >= 8.3
- ThinkPHP 8
- initearth/think-enum dev-main（本地 path 仓库）
- topthink/think-view ^2.0

## 安装

```bash
composer require initearth/think-response
```

发布配置文件（可选）：

```bash
php think vendor:publish
```

## 快速开始

```php
use Initearth\ThinkResponse\Facade\Response;

class UserController
{
    public function index()
    {
        return Response::success(User::select());
    }

    public function read(int $id)
    {
        return Response::success(User::find($id));
    }

    public function save()
    {
        return Response::created(['id' => 1]);
    }
}
```

成功响应：

```json
{
  "status": "success",
  "code": 200,
  "message": "操作成功",
  "data": {
    "id": 1,
    "nickname": "admin"
  },
  "error": {}
}
```

失败响应：

```php
return Response::fail('账户或密码错误', 401);
```

```json
{
  "status": "error",
  "code": 401,
  "message": "账户或密码错误",
  "data": {},
  "error": {}
}
```

## 业务码枚举

推荐在应用中集中定义业务码：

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

`EnumEnhance` 来自 `initearth/think-enum`，提供 `fromValue()`、`description()`、`toArray()` 等能力。

然后在 `config/response.php` 中注册：

```php
'enum'        => \App\Enums\ResponseCode::class,
'locale'      => 'enums',
'strict_code' => false,
```

即可直接使用枚举：

```php
Response::success($token, '登录成功', ResponseCode::LoginSuccess);
Response::fail('', ResponseCode::LoginError);
```

语言包按 `think-enum` 的约定查找，键名为「分组名 + 枚举类名 + 枚举值」的小写形式：

```php
// app/lang/zh-cn/enums.php
return [
    strtolower(\App\Enums\ResponseCode::class . '.200101') => '登录成功',
    strtolower(\App\Enums\ResponseCode::class . '.500102') => '登录失败',
];
```

## 分页

```php
return Response::success(User::paginate(10));
```

```json
{
  "status": "success",
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": [
      {"id": 1, "nickname": "admin"}
    ],
    "meta": {
      "pagination": {
        "count": 1,
        "per_page": 10,
        "current_page": 1,
        "last_page": 3,
        "total": 21,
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

## 常用方法

```php
Response::success($data, $message, $code);
Response::ok($message);
Response::localize(200101);
Response::created($data, $message, $location);
Response::accepted($data, $message, $location);
Response::noContent($message);

Response::fail($message, $code, $errors);
Response::errorBadRequest($message);
Response::errorUnauthorized($message);
Response::errorForbidden($message);
Response::errorNotFound($message);
Response::errorMethodNotAllowed($message);
Response::errorInternal($message);
```

辅助函数：

```php
json_success($data, $message, $code);
json_fail($message, $code, $errors);
```

## HTML 模板跳转

本包内置基于 `think-view` 的跳转模板。普通 HTML 请求渲染模板，Ajax/JSON 请求仍返回标准五字段 JSON。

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
return $this->html('登录成功', $user, 200101, null, 'index/index', null, 2);
return $this->html('登录失败', null, 500102, null, 'login/index');
return $this->redirect('/admin/index/index');
```

也可通过 Facade 调用：

```php
use Initearth\ThinkResponse\Facade\Response;

Response::html('登录成功', $user, 200101, null, 'index/index');
Response::html('登录失败', null, 500102, null, 'login/index');
Response::redirect('/admin/index/index');
```

模板变量：

| 变量 | 说明 |
| --- | --- |
| `$status` | `success`、`error`、`fail` |
| `$code` | 业务码，与 JSON 响应一致 |
| `$message` | 已 HTML 转义的提示信息 |
| `$data` | 原始数据 |
| `$error` | 错误数据 |
| `$meta.jump.url` | 已 HTML 转义的跳转地址 |
| `$meta.jump.urlJson` | 已 JSON 编码的跳转地址，供 JS 使用 |
| `$meta.jump.wait` | 等待秒数 |
| `$meta.jump.back` | 是否返回上一页 |

配置位于 `config/response.php` 的 `jump` 段：

```php
'jump' => [
    'success_tmpl'          => null,
    'error_tmpl'            => null,
    'default_url'           => '/',
    'allowed_referer_hosts' => [],
    'wait'                  => 3,
    'auto'                  => false,
],
```

`success_tmpl` / `error_tmpl` 支持传入自定义 think-view 模板绝对路径；路径不存在时自动回退到内置模板。

## 字段配置

在 `config/response.php` 中调整：

```php
'fields' => [
    'message'   => ['show' => true, 'alias' => 'msg'],
    'debug'     => ['show' => false],
    'data.data' => ['show' => true, 'alias' => 'data.list'],
],
```

响应会变为：

```json
{
  "status": "success",
  "code": 200,
  "msg": "操作成功",
  "data": {
    "list": []
  },
  "error": {}
}
```

`show` 为 `false` 时该字段不会输出；`alias` 支持点路径。修改顶层字段别名时，嵌套字段的点路径需要同步修改。

## 业务码与消息

业务码采用「HTTP 状态码前三位 + 三位业务编号」的形式：

```php
const SERVICE_REGISTER_SUCCESS = 200101;
const SERVICE_LOGIN_ERROR      = 500102;
```

`200101` 的 HTTP 状态码为 `200`，`status` 为 `success`；`500102` 的 HTTP 状态码为 `500`，`status` 为 `fail`。

消息读取优先级：

1. 方法中显式传入的 `message`
2. 语言包中的消息
3. `config/response.php` 的 `messages`
4. 内置的 HTTP 状态码中文描述

语言包使用 `think-enum` 的标准键名，位于 `app/lang/zh-cn/enums.php`（需要 `config/lang.php` 开启 `allow_group`）：

```php
use App\Enums\ResponseCode;

return [
    strtolower(ResponseCode::class . '.200101') => '注册成功',
    strtolower(ResponseCode::class . '.500102') => '登录失败',
];
```

```php
return Response::localize(200101);
```

### HTTP 状态码描述

HTTP 状态码由 `initearth/think-enum` 的 `Initearth\enum\think\support\enums\HttpStatusCode` 枚举统一校验。内置中文描述优先；未内置的状态码（如 `402`、`418`）可以通过 `think-enum` 的枚举描述机制补充：

```php
// app/lang/zh-cn/enums.php（需 config/lang.php 开启 allow_group）
use Initearth\enum\think\support\enums\HttpStatusCode;

return [
    strtolower(HttpStatusCode::class . '.402') => '需要付款',
    strtolower(HttpStatusCode::class . '.418') => '我是茶壶',
];
```

未配置语言包时使用 `config/response.php` 的 `default_message` 兜底。

## 异常处理

包内置的异常处理器会在以下情况返回统一 JSON：

- 请求头 `Accept` 包含 `json`
- AJAX 请求
- 请求体为 JSON

如需所有请求都返回 JSON，将配置项 `exception.always` 设为 `true`。

### 自动接管

当应用没有自定义 `think\exception\Handle` 绑定时，服务提供者会自动接管默认异常处理器，无需额外操作。

### 已有自定义异常处理器

如果 `app/provider.php` 中绑定了自己的异常处理器，可将其改为继承包的处理器：

```php
namespace app;

use Initearth\ThinkResponse\Exception\Handle as ResponseHandle;

class ExceptionHandle extends ResponseHandle
{
}
```

也可以在 `config/response.php` 中设置：

```php
'exception' => [
    'override' => true,
],
```

强制替换自定义异常处理器（应用自身的异常处理逻辑会失效）。

### 异常映射

```php
'exception' => [
    'map' => [
        \think\exception\ValidateException::class => [
            'code'    => 422,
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

`expose` 为 `true` 时，会使用异常自身消息覆盖 `message`。`error`、`headers`、`options` 分别用于覆盖响应错误字段、响应头和 `ThinkResponse::options()` 参数。

表单验证异常响应：

```json
{
  "status": "error",
  "code": 422,
  "message": "验证失败",
  "data": {},
  "error": {
    "email": [
      "邮箱不能为空"
    ]
  }
}
```

## 失败响应 HTTP 状态码

```php
// 严格模式：业务码前三位作为 HTTP 状态码
'error_code' => false,

// 所有失败响应返回 HTTP 200
'error_code' => 200,

// 所有失败响应返回 HTTP 500
'error_code' => 500,
```

## ThinkPHP-PanGu - 盘古ThinkPHP开源索引!
面向 ThinkPHP 的开源工程索引：组件、框架、服务与发布工具，按能力组织，持续整理。
- 仓库地址：**<https://github.com/initearth/ThinkPHP-PanGu/>**
- 在线站点：**<https://initearth.github.io/ThinkPHP-PanGu/>**

## 许可

Apache-2.0