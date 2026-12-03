# think-response

为 ThinkPHP 8.1 API 提供统一响应结构、业务码语义与异常响应。遵循 ThinkPHP 8 开发规范（PSR-2 / PSR-4、目录小写下划线、类文件与类名一致、方法小驼峰、配置小写下划线）。

## 特性

- 四个意图入口：`success()`、`redirect()`、`error()`、`fail()`，参数顺序统一
- 固定五字段响应：`status`、`code`、`message`、`data`、`error`
- 3 位 HTTP 状态码与 6 位业务码，业务码前三位决定 HTTP 状态
- 业务码解析只有一条路径，默认 `strict`，非法码与意图不匹配直接抛异常
- 枚举消息、语言包与 `BackedEnum` 业务码
- 统一格式化 `Arrayable`、`JsonSerializable`、`toArray()` 对象与分页数据
- 构造函数注入与 IDE 友好 Facade 双入口
- 异常解析独立为 `ExceptionMapper`，处理器只做协商与委托
- 服务无状态，适用于 Think-Swoole 常驻内存场景

## 环境

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| `ext-json` | 必需 |
| `initearth/think-enums` | GitHub main（VCS 仓库 + `composer.lock` 固定提交） |

上游 `initearth/think-enums` 未发布 tag/Packagist 版本，本项目通过 VCS 仓库依赖其 `main` 分支，并在 `composer.lock` 中固定提交，CI 使用 `composer install` 复现。

## 安装

```bash
composer require initearth/think-response
php think service:discover
php think vendor:publish
```

检查解析结果：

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

Facade 只委托容器中的 `Response`，`@method static` 文档块由测试保证与真实签名一致。

## 响应结构

```json
{
  "status": "success",
  "code": 200000,
  "message": "操作成功",
  "data": {"id": 1},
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

`status` 由业务码推导：1xx/2xx/3xx 为 `success`，4xx 为 `error`，5xx 为 `fail`。HTTP 状态为 204/205 时响应体为空。

## API

四个方法参数顺序一致：`(mixed $payload, string $message, BackedEnum|int $code, array $headers, array $options)`。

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

默认 `strict` 策略下，业务码非法或与调用意图不符会抛出 `InvalidArgumentException`；需要旧的归一化行为时显式配置 `'code_policy' => 'coerce'`。

## 业务码

- 3 位码：直接使用 HTTP 状态码，如 `200`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，如 `401005`、`200101`

枚举可直接使用：

```php
namespace App\Enums;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

enum ResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LOGIN_SUCCESS = 200101;
    case LOGIN_ERROR   = 500102;
}
```

注意上游 `think-enums` 新版的 FQCN：`contract\EnhancedEnum`、`support\EnumEnhance`、`enums\HttpStatusCode`、`i18n\EnumI18n`。

注册到 `config/think_response.php`：

```php
'enum' => [\App\Enums\ResponseCode::class],
```

消息优先级：显式传入的 `message` → 语言包 → `messages` 配置 → 枚举描述 → 内置 HTTP 描述 → `default_message`。语言包分组由 `locale` 决定，键格式为 `<枚举短类名> => [<case name> => 文案]`。

## 数据格式化

`Formatter` 递归处理 `Arrayable`、`JsonSerializable`、带 `toArray()` 的对象及嵌套数组，最大深度 64。空数据输出 `{}`。分页数据固定输出为 `data.data` 与 `data.meta.pagination`。

顶层结构始终只有 `status`、`code`、`message`、`data`、`error` 五个字段。

## 异常处理

启用内置处理器时，服务始终接管 `think\exception\Handle`。通过 `json_mode` 决定哪些请求返回 JSON：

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

## 配置参考

| 配置 | 默认值 | 说明 |
| --- | --- | --- |
| `enum` | `null` | 业务码枚举类名或类名数组 |
| `locale` | `enums` | 语言包分组名 |
| `code_policy` | `strict` | `strict` / `coerce` |
| `enum_output` | `value` | `value` / `description` / `label_value` |
| `messages` | `200` / `500` 中文消息 | 完整业务码对应消息 |
| `default_message` | 成功/错误/失败中文 | 兜底消息 |
| `exception.enable` | `true` | 是否接管默认异常处理器 |
| `exception.json_mode` | `negotiate` | `negotiate` / `always` / `never` |
| `exception.debug` | `null` | 是否暴露异常原始消息，`null` 跟随 `app.debug` |
| `exception.map` | 见配置文件 | 异常类到响应规则的映射，完整替换默认规则 |

完整默认值见 `src/config/think_response.php`。

## 自定义格式化

容器绑定 `Formatter` 契约即可替换默认实现：

```php
use Initearth\ThinkResponse\contract\Formatter;

$this->app->bind(Formatter::class, \App\Support\ApiFormatter::class);
```

契约只有两个方法：`format(Code $code, string $message, mixed $data = null, mixed $errors = null): array` 与 `paginate(Paginator $paginator): array`。`ArrayFormatter` 继承该契约，便于其他包复用。

## 开发

```bash
composer test
composer analyse
composer cs-check
```

CI 在 PHP 8.4 下执行 `composer validate --strict`、PHP-CS-Fixer（PSR-12）、PHPStan Level 9 + strict-rules 与 PHPUnit。

## 许可

Apache-2.0
