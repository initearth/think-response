# think-response

为 ThinkPHP 8.1 API 提供统一响应结构、业务码语义与异常响应。可与 `initearth/think-jwt` 等认证包协作，共用同一套响应外壳与消息解析链路。

## 特性

- 极简入口：`success()`、`error()`、`fail()`
- 固定五字段响应：`status`、`code`、`message`、`data`、`error`
- 3 位 HTTP 状态码与 6 位业务码，业务码前三位自动映射 HTTP 状态
- `code` 支持 `int` 与 `BackedEnum`
- 业务码支持枚举消息、语言包与调用意图校验
- 统一格式化 `Arrayable`、`JsonSerializable`、`toArray()` 对象与分页数据
- 构造函数注入与 IDE 友好 Facade 双入口
- 内置异常处理器，支持异常映射、`ResponsiveException` 与内容协商
- 服务无状态，适用于 Think-Swoole 常驻内存场景

## 环境

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| `ext-json` | 必需 |
| `initearth/think-enums` | `dev-main` |

CI 在 PHP `8.4` 下执行 `composer validate`、PHPStan Level 9 与 PHPUnit 测试。

## 安装

```bash
composer require initearth/think-response
php think service:discover
php think vendor:publish
```

`service:discover` 生成 `vendor/services.php`，自动注册本包服务；`vendor:publish` 将默认配置发布到宿主项目的 `config/think_response.php`。

检查当前解析结果：

```bash
php think response:config
```

## 快速开始

### 构造函数注入

```php
use Initearth\ThinkResponse\Response;

final class UserController
{
    public function __construct(private readonly Response $response)
    {
    }

    public function index()
    {
        return $this->response->success(User::select(), '获取成功', 200000);
    }
}
```

### Facade

```php
use Initearth\ThinkResponse\facade\Response;

return Response::success(['id' => 1], '获取成功', 200000);
```

Facade 只委托容器中的 `Response` 服务，不持有状态，并带有完整参数 PHPDoc 供 IDE 补全。

## 响应结构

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

| 字段 | 说明 |
| --- | --- |
| `status` | `success`、`error`、`fail` |
| `code` | 业务码 |
| `message` | 对外提示信息 |
| `data` | 业务数据；空数据输出 `{}` |
| `error` | 错误详情；空错误输出 `{}` |

`status` 由业务码推导：

| HTTP 状态前缀 | `status` |
| --- | --- |
| `1xx`、`2xx`、`3xx` | `success` |
| `4xx` | `error` |
| `5xx` | `fail` |

HTTP 状态为 `204` 或 `205` 时，响应体为空。

## API

### `success()`

```php
public function success(
    array|object|bool|int|float|string|null $data = null,
    string $message = '',
    BackedEnum|int $code = 200,
    array $headers = [],
    array $options = []
): \Initearth\ThinkResponse\http\JsonResponse
```

```php
$this->response->success(User::select(), '获取成功', 200000);

$this->response->success(['id' => 1], '创建成功', 201001, [
    'Location' => '/users/1',
]);

$this->response->success([], '', 204);
```

### `error()` / `fail()`

`error()` 用于 4xx 客户端错误，`fail()` 用于 5xx 服务端错误。

```php
public function error(
    string $message = '',
    BackedEnum|int $code = 400,
    array|object|bool|int|float|string|null $errors = null,
    array $headers = [],
    array $options = []
): \Initearth\ThinkResponse\http\JsonResponse
```

```php
public function fail(
    string $message = '',
    BackedEnum|int $code = 500,
    array|object|bool|int|float|string|null $errors = null,
    array $headers = [],
    array $options = []
): \Initearth\ThinkResponse\http\JsonResponse
```

```php
$this->response->error('数据不存在', 404);

$this->response->error('验证失败', 422001, [
    'email' => ['邮箱格式不正确'],
]);

$this->response->fail('删除失败', 500001);
```

三个入口分别校验业务码与调用意图：1xx/2xx/3xx 用 `success()`，4xx 用 `error()`，5xx 用 `fail()`。默认模式下，意图不匹配的码会归一化为 `200`、`400` 或 `500`；`strict_code = true` 时抛出 `InvalidArgumentException`。`format()` 只按业务码推导 `status`，不做意图校验。

## 业务码

支持两种业务码：

- 3 位码：直接使用 HTTP 状态码，例如 `200`、`401`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，例如 `401005`

6 位码的前三位必须是受支持的 HTTP 状态码。`0` 不是合法成功码。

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

业务码发布后应保持不变。客户端应以 `status + code` 判断结果，不依赖消息文本。

### 枚举与消息

```php
namespace App\Enums;

use Initearth\ThinkEnums\support\contracts\EnhancedEnum;
use Initearth\ThinkEnums\support\traits\EnumEnhance;

enum ResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess = 200101;
    case LoginError   = 500102;
}
```

注册到 `config/think_response.php`：

```php
'enum' => [
    \App\Enums\ResponseCode::class,
    \Initearth\ThinkJwt\Enums\JwtErrorCode::class,
],
```

`enum` 接受单个枚举类名或类名数组。多个枚举按顺序查找消息，首个命中生效。

消息查找优先级：

1. 调用时显式传入的非空 `$message`
2. 枚举语言包消息
3. `messages` 配置
4. 枚举描述：`DescribedEnum::responseDescription()` 或 `DescribableEnum` 的解析结果
5. `Status::MESSAGES` 内置中文描述
6. `default_message` 兜底

语言包键名由 `think-enums` 的 `EnumTranslationKey` 构造：

```php
// app/lang/zh-cn/enums.php
use App\Enums\ResponseCode;

return [
    'enums' => [
        ResponseCode::class . '.i:200101' => '登录成功',
        ResponseCode::class . '.i:500102' => '登录失败',
    ],
];
```

语言包分组读取需要开启 ThinkPHP 的 `lang.allow_group`，并加载 `enums` 分组文件。

`messages` 使用完整业务码作为键：

```php
'messages' => [
    200000 => '操作成功',
    200101 => '登录成功',
    500102 => '登录失败',
],
```

### HTTP 状态码

HTTP 状态码始终由业务码前三位决定，不提供覆盖配置。

## 数据格式化

`Formatter` 递归处理：

- `think\contract\Arrayable`
- `JsonSerializable`
- 具有 `toArray()` 方法的对象
- 数组中的嵌套元素

最大递归深度为 64，超过时抛出 `InvalidArgumentException`。

空数据统一输出 `{}`：

```php
$this->response->success();
// data: {}
// error: {}
```

字符串错误会规范化：

```php
$this->response->error('参数错误', 422, '邮箱格式不正确');
// error: {"message":"邮箱格式不正确"}
```

### 分页

```php
return $this->response->success(User::paginate(15));
```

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

分页列表固定输出为 `data.data`，分页元信息固定输出为 `data.meta.pagination`。

顶层结构始终只有 `status`、`code`、`message`、`data`、`error` 五个字段。

## 异常处理

内置处理器在以下请求返回统一 JSON：

- `Accept` 包含 `json`
- AJAX 请求
- JSON 请求体

设置 `exception.always = true` 可让所有请求返回 JSON 异常响应。应用未绑定自定义 `think\exception\Handle` 时，服务会自动接管默认处理器；也可继承本包处理器：

```php
namespace app;

use Initearth\ThinkResponse\exception\Handle as ResponseHandle;

class ExceptionHandle extends ResponseHandle
{
}
```

设置 `exception.override = true` 可强制替换容器中的异常处理器绑定。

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

| 配置 | 说明 |
| --- | --- |
| `code` | 业务码，支持 `int` 或 `BackedEnum` |
| `message` | 对外显示的消息 |
| `expose` | 为 `true` 时用异常自身消息覆盖 `message` |
| `error` | 覆盖 `error` 字段 |
| `headers` | 附加响应头 |
| `options` | 传给 `think\Response::options()` |

`map_merge = true` 时与内置映射合并；设为 `false` 时使用应用映射完整替换。

映射按异常继承距离匹配：距离越近越优先；同级时类优先于接口，再按配置顺序。`ValidateException` 的错误详情自动写入 `error`。

### ResponsiveException

实现该契约的异常会被优先读取：

```php
use Initearth\ThinkResponse\contract\ResponsiveException;

class BusinessException extends \RuntimeException implements ResponsiveException
{
    public function __construct(
        private readonly int $businessCode,
        ?string $message = null
    ) {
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

异常读取优先级：

1. `ResponsiveException`
2. `think\exception\HttpException`
3. `exception.map` 中按继承距离匹配的异常
4. 未匹配异常：由 `exception.debug` 决定是否暴露原始消息

与 `think-jwt` 协作时，注册 `JwtErrorCode` 枚举即可让认证错误使用统一消息；`JwtException` 实现 `ResponsiveException`，本包不依赖 `think-jwt`。

## 前端约定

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

- 业务结果以响应体 `status` 与 `code` 为准
- `2xx` 表示传输成功；`4xx` / `5xx` 会进入 request 的 reject 分支，需在错误拦截器中读取 `error.response.data`
- 成功响应取 `data`；失败响应展示 `message`，详情取 `error`

## 配置参考

| 配置 | 默认值 | 说明 |
| --- | --- | --- |
| `enum` | `null` | 业务码枚举类名或类名数组 |
| `locale` | `enums` | 语言包分组名 |
| `enum_output` | `value` | 枚举输出：`value` / `description` / `label_value` |
| `strict_code` | `false` | 非法业务码或意图不匹配时是否抛异常 |
| `messages` | `200` / `500` 中文消息 | 完整业务码对应消息 |
| `default_message` | 成功/客户端错误/失败中文 | 兜底消息 |
| `exception.enable` | `true` | 是否启用内置异常处理器 |
| `exception.override` | `false` | 是否强制替换容器中的异常处理器 |
| `exception.always` | `false` | 是否所有请求都返回 JSON 异常响应 |
| `exception.debug` | `null` | 是否暴露异常原始消息，`null` 跟随 `app.debug` |
| `exception.debug_detail` | `false` | 是否附带异常类、文件、行号与调用栈 |
| `exception.map_merge` | `true` | 是否合并内置异常映射 |
| `exception.map` | 见配置文件 | 异常类到响应规则的映射 |

完整默认值见 `src/config/think_response.php`。

## 自定义格式化

容器绑定以下契约即可替换默认实现：

```php
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;

$this->app->bind(FormatterContract::class, \App\Support\ApiFormatter::class);
```

- `Formatter`：`success()`、`error()`、`fail()`
- `ArrayFormatter`：`format()`、`paginate()`

返回数组时实现 `ArrayFormatter` 即可供其他包复用。

## 开发

```bash
composer test
composer analyse
```

`composer test` 运行 PHPUnit 测试套件，`composer analyse` 执行 PHPStan Level 9 严格检查。

## 许可

Apache-2.0
