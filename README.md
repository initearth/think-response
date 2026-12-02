# think-response

为 ThinkPHP 8 API 提供统一响应结构、业务码规范和异常响应。可与 `initearth/think-jwt` 配合，形成一致的认证失败响应。

## 特性

- 极简公开 API：`success()`、`fail()`
- 固定五字段响应：`status`、`code`、`message`、`data`、`error`
- 支持 3 位 HTTP 状态码与 6 位业务码，业务码前三位自动映射 HTTP 状态
- `code` 支持 `int` 与 `BackedEnum`，非法码可降级或抛异常
- 支持 `Formatter` 容器替换
- 支持模型、集合、数组、分页数据的统一格式化
- 固定五字段 schema，业务层不能重命名或隐藏顶层字段
- 支持业务码枚举与多语言消息
- 内置统一异常处理器，支持异常映射、`ResponsiveException` 契约与内容协商
- 支持构造函数注入与 IDE 友好 Facade 两种调用方式；兼容 ThinkPHP 8 服务自动发现

## 环境

- PHP `>= 8.4`
- ThinkPHP `^8.1`
- `ext-json`
- `initearth/think-enum ^4.0`

当前代码的兼容范围：

| 本包版本 | PHP | ThinkPHP | `initearth/think-enum` |
| --- | --- | --- | --- |
| `v5.0.0` | `>= 8.4` | `^8.1` | `^4.0` |

CI 覆盖 PHP `8.4`、`8.5`；后续发版时按实际测试结果扩展此表。

## 安装

```bash
composer require initearth/think-response
```

`extra.think.services` 声明了 `Service`，`extra.think.config` 声明了默认配置映射。宿主项目执行：

```bash
php think service:discover
php think vendor:publish
```

即可生成 `vendor/services.php` 自动注册服务，并将默认配置发布为宿主项目的 `config/response.php`。发布后应用配置优先于包内默认值。

## 响应结构

`success()` 与 `fail()` 默认返回固定五字段结构：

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
| `code` | 业务码；6 位码前三位代表 HTTP 状态码 |
| `message` | 对外提示信息 |
| `data` | 业务数据；空数据输出 `{}` |
| `error` | 错误详情；空错误输出 `{}` |

`status` 由业务码映射的 HTTP 状态推导：

| HTTP 状态前缀 | `status` |
| --- | --- |
| `1xx`、`2xx`、`3xx` | `success` |
| `4xx` | `error` |
| `5xx` | `fail` |

当 HTTP 状态为 `204` 或 `205` 时，响应体为空，不输出五字段结构。

## API

所有示例假设控制器通过构造函数注入 `Response` 服务：

```php
use Initearth\ThinkResponse\Response;

final class UserController
{
    public function __construct(private readonly Response $response)
    {
    }
}
```

### `$response->success()`

返回成功响应，默认业务码为 `200`。

```php
$this->response->success(User::select(), '获取成功', 200000);

$this->response->success(['id' => 1], '创建成功', 201001, [
    'Location' => '/users/1',
]);

$this->response->success([], '', 204);
```

签名：

```php
public function success(
    array|object|bool|int|float|string|null $data = null,
    string $message = '',
    BackedEnum|int $code = 200,
    array $headers = [],
    array $options = []
): \Initearth\ThinkResponse\Http\JsonResponse
```

需要 `Location` 时直接通过 `$headers` 传入。本包不提供 `created()`、`accepted()`、`ok()`、`localize()`、`noContent()` 等快捷方法，统一用 `success()` 加参数表达。

### `$response->fail()`

返回失败响应，默认业务码为 `500`。`data` 固定为空对象，`error` 由 `$errors` 规范化后写入。

```php
$this->response->fail('删除失败', 500001);

$this->response->fail('数据不存在', 404);

$this->response->fail('验证失败', 422001, [
    'email' => ['邮箱格式不正确'],
]);
```

签名：

```php
public function fail(
    string $message = '',
    BackedEnum|int $code = 500,
    array|object|bool|int|float|string|null $errors = null,
    array $headers = [],
    array $options = []
): \Initearth\ThinkResponse\Http\JsonResponse
```

本包不提供 `errorBadRequest()`、`errorUnauthorized()`、`errorForbidden()`、`errorNotFound()`、`errorMethodNotAllowed()`、`errorInternal()` 等快捷方法，统一用 `fail()` 加业务码表达。

`success()` / `fail()` 会校验业务码与调用意图：码与意图相反时默认归一化为 `200` / `500`；开启 `strict_code` 时抛 `InvalidArgumentException`。`format()` 的 `status` 仍只由业务码推导，不受该校验影响。

### 门面入口（可选）

宿主项目也可使用带完整 PHPDoc 的 Facade，IDE 可直接补全参数：

```php
use Initearth\ThinkResponse\Facade\Response;

Response::success(User::select(), '获取成功', 200000);

Response::fail('数据不存在', 404);
```

门面仅委托容器中的 `Initearth\ThinkResponse\Response` 服务，不持有任何状态；核心代码仍通过构造函数注入。

## 容器替换

默认实现可通过 ThinkPHP 容器替换：

- `Initearth\ThinkResponse\Contracts\Formatter`

在应用服务提供者中绑定：

```php
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;

$this->app->bind(FormatterContract::class, \App\Support\ApiFormatter::class);
```

自定义实现只需满足 `Formatter` 接口的 `success()`、`fail()`。如需数组输出，可额外实现 `ArrayFormatter` 的 `format()`、`paginate()`；`think-jwt` 的 `ResultRenderer` 会显式依赖该契约。

## 业务码规范

支持两类业务码：

- 3 位码：直接使用标准 HTTP 状态码，例如 `200`、`401`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，例如 `401005`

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

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum ResponseCode: int implements EnhancedEnum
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
    \Initearth\ThinkJwt\Enums\JwtErrorCode::class,
],
```

`enum` 支持单个枚举类名或枚举类名数组。多个枚举按顺序查找消息，首个命中的生效。枚举必须显式配置；本包不再提供全局静态注册入口。

消息查找优先级：

1. 方法显式传入的非空 `$message`
2. 枚举语言包消息
3. `config/response.php` 的 `messages`
4. 枚举实现的 `DescribedEnum::responseDescription()`，或 `DescribableEnum` 枚举通过注入解析器得到的描述
5. `Status::MESSAGES` 内置中文描述
6. `default_message` 兜底消息

语言包键名由 `think-enum` 的 `Initearth\ThinkEnum\Support\Key\EnumTranslationKey` 统一构造：分组名 + 枚举类名 + `i:`/`s:` 前缀的值；歧义枚举会自动追加 case 名称。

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

翻译读取统一走 `think-enum v4` 的 `TranslationProvider` 与 `EnumDescriptionResolver`，二者由容器注入；不再提供全局 `TranslationProviderRegistry`。使用前需开启 ThinkPHP 的 `lang.allow_group`，并通过应用配置或 `Initearth\ThinkEnum\Support\Integration\EnumLangLoader` 加载分组文件。

`messages` 的键是归一化后的完整业务码。使用 6 位码时应写完整值：

```php
'messages' => [
    200000  => '操作成功',
    200101  => '登录成功',
    500102  => '登录失败',
],
```

### HTTP 状态码策略

```php
'http_status' => 'strict',     // 严格模式：按业务码前三位
'http_status' => 'always_200', // 所有失败响应返回 HTTP 200
'http_status' => 'always_500', // 所有失败响应返回 HTTP 500
```

`http_status` 只影响失败响应的 HTTP 状态。无论 HTTP 状态如何配置，响应体的 `status` 与 `code` 始终按业务码生成。旧键名 `error_code` 和字符串数字策略已移除，配置会直接报错。

## 数据格式化

`Formatter` 会递归处理：

- `think\contract\Arrayable`
- `JsonSerializable`
- 具有 `toArray()` 方法的对象
- 数组中的嵌套元素

最大递归深度为 64，超过时抛 `InvalidArgumentException`。

空数据统一输出 `{}`：

```php
$this->response->success();
// data: {}
// error: {}
```

字符串错误会规范化：

```php
$this->response->fail('参数错误', 422, '邮箱格式不正确');
// error: {"message":"邮箱格式不正确"}
```

### 分页

```php
return $this->response->success(User::paginate(15));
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

分页列表固定输出为 `data.data`，分页元信息固定输出为 `data.meta.pagination`。响应 schema 不提供重命名能力。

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

### 固定 schema

响应顶层始终只有 `status`、`code`、`message`、`data`、`error` 五个字段。配置不再提供 `fields.show` / `fields.alias`，未知配置键会直接抛 `InvalidArgumentException`。如需不同协议外壳，请在业务层或独立适配包中转换。

## 异常处理

内置异常处理器会在以下情况返回统一 JSON：

- `Accept` 包含 `json`
- AJAX 请求
- JSON 请求体

设置 `exception.always = true` 可让所有请求都返回 JSON 异常响应。

应用未绑定自定义 `think\exception\Handle` 时，服务提供者会自动接管默认异常处理器。已有自定义异常处理器时可继承本包处理器：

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

| 配置 | 说明 |
| --- | --- |
| `code` | 业务码，为 `int` 或 `BackedEnum`（数字字符串 back value 也可），前三位决定 HTTP 状态 |
| `message` | 对外显示的消息 |
| `expose` | 为 `true` 时用异常自身消息覆盖 `message` |
| `error` | 覆盖 `error` 字段 |
| `headers` | 附加响应头 |
| `options` | 传给 `think\Response::options()` |

默认与内置映射合并；如需完全替换（例如删除内置的 `ValidateException` 规则），设置 `exception.map_merge = false`：

```php
'exception' => [
    'map_merge' => false,
    'map'       => [
        \app\exception\BusinessException::class => ['code' => 400001, 'message' => '业务处理失败'],
    ],
],
```

映射按异常继承距离匹配：距离越近越优先，同级时类优先于接口，再按配置顺序。`ValidateException` 的错误详情会自动写入 `error` 字段。

### ResponsiveException

实现 `Initearth\ThinkResponse\Contracts\ResponsiveException` 的异常会被优先读取，无需逐条配置 `exception.map`：

```php
use Initearth\ThinkResponse\Contracts\ResponsiveException;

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
3. `exception.map` 中按继承距离匹配的类（具体类优先）
4. 未匹配异常：根据 `exception.debug` 决定是否暴露原始消息

## 与 think-jwt 集成

`think-response` 不依赖 `think-jwt`。认证语义由 `think-jwt` 定义，响应外壳与消息解析由本包统一处理。使用前需在 `config/response.php` 中显式登记枚举：

```php
'enum' => [
    \Initearth\ThinkJwt\Enums\JwtErrorCode::class,
],
```

集成要点：

- `JwtException` 实现 `ResponsiveException`
- Token 类错误统一返回 HTTP `401`
- 权限不足由应用层返回 HTTP `403`，例如业务码 `403001`
- 对外 `code` 统一使用 6 位业务码
- 消息由 `JwtErrorCode` 维护，不暴露 JWT 库原始异常

JWT 业务码清单以 [think-jwt README](https://github.com/initearth/think-jwt#readme) 为准；本包不维护第二份码表。

异常处理器已启用时，中间件可直接抛出异常：

```php
use Initearth\ThinkJwt\Exception\JwtException;

try {
    $payload = Jwt::Parse(Jwt::getClientToken(), 1);
} catch (JwtException $e) {
    throw $e;
}
```

未启用时手动转换：

```php
use think\exception\HttpResponseException;

throw new HttpResponseException($this->response->fail('', $e->responseCode()));
```

## 前端 request 对接约定

后端同时返回 HTTP 状态码和统一响应体，前端应遵守以下约定：

1. 业务结果以响应体 `status` 与 `code` 为准，不只看 HTTP 状态
2. 默认 HTTP `2xx` 表示传输成功；`4xx` / `5xx` 会进入前端 request 的 reject 分支，需在响应错误拦截器中读取 `error.response.data`
3. `4010xx` 表示认证失败，可用于触发刷新令牌或跳转登录；`403001` 表示权限不足
4. 成功响应直接取 `data`；失败响应展示 `message`，需要详情时读取 `error`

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
| `http_status` | `strict` | 失败响应 HTTP 状态策略：`strict` / `always_200` / `always_500` |
| `enum` | `null` | 业务码枚举类名或类名数组 |
| `locale` | `enums` | 语言包分组名 |
| `enum_output` | `value` | `data`/`error` 中枚举输出策略：`value` / `description` / `label_value` |
| `strict_code` | `false` | 非法业务码是否抛异常 |
| `messages` | `200` / `500` 中文消息 | 完整业务码对应消息 |
| `default_message` | 成功/失败中文 | 兜底消息 |
| `exception` | 见配置文件 | 异常处理器配置 |

## 开发

```bash
composer test
composer analyse
composer cs-check
composer cs-fix
```

## 示例

`examples/` 提供一组可直接复制进 ThinkPHP 8 应用的调试文件，不参与本包自动加载、PHPStan 与 PHP-CS-Fixer 扫描。

| 文件 | 说明 |
| --- | --- |
| `examples/config/response.php` | 调试配置：严格业务码、枚举、固定 schema、异常调试开关 |
| `examples/enums/ResponseCode.php` | `BackedEnum` + `DescribedEnum` 业务码示例 |
| `examples/exception/BusinessException.php` | `ResponsiveException` 异常示例 |
| `examples/controller/ResponseDemo.php` | 成功、失败、分页、异常、严格码调试接口 |
| `examples/route/response.php` | 接口路由清单 |
| `examples/lang/zh-cn/enums.php` | 语言包消息优先级示例 |

复制方式：

```text
examples/config/response.php             -> config/response.php
examples/enums/ResponseCode.php          -> app/enums/ResponseCode.php
examples/exception/BusinessException.php -> app/exception/BusinessException.php
examples/controller/ResponseDemo.php     -> app/controller/ResponseDemo.php
examples/route/response.php              -> route/response.php（或追加到 route/app.php）
examples/lang/zh-cn/enums.php            -> app/lang/zh-cn/enums.php
```

语言包示例使用 `enums` 分组外壳，需在应用中开启 `lang.allow_group` 并加载该分组文件，否则语言包消息不会生效。

调试接口：

| 路由 | 验证点 |
| --- | --- |
| `GET /response/success` | 显式消息与固定五字段结构 |
| `GET /response/created` | `201` 与 `Location` 响应头 |
| `GET /response/no-content` | `204` 空响应体 |
| `GET /response/fail` | 配置消息与 `error` 详情 |
| `GET /response/validation` | 枚举消息与字段错误 |
| `GET /response/enum` | 枚举业务码消息解析 |
| `GET /response/paginate` | `data.data` 与 `data.meta.pagination` |
| `GET /response/exception` | `ResponsiveException` 与 `debug_detail` |
| `GET /response/strict` | `strict_code=true` 时非法码抛异常 |

```bash
php think run
curl -i http://127.0.0.1:8000/response/success
curl -i http://127.0.0.1:8000/response/fail
curl -i http://127.0.0.1:8000/response/exception
```

生产环境请关闭 `exception.always`、`exception.debug`、`exception.debug_detail`，并按需要把 `strict_code` 改回 `false`。

## 许可

Apache-2.0
