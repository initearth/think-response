# think-response

安装不等于启用：本包安装后不会自动改变宿主项目的中间件、路由、事件或异常处理。为 ThinkPHP 8.1 API 提供统一响应结构、业务码语义与可选异常响应，遵循 PSR-1 / PSR-4 / PSR-12。

完整文档见 [think-response 文档站](https://initearth.github.io/think-response/)；可复制的接入示例见 [examples/](examples/)。

## 目录

- [特性](#特性)
- [环境](#环境)
- [安装](#安装)
- [启用指引](#启用指引)
- [快速开始](#快速开始)
  - [构造函数注入](#构造函数注入)
  - [Facade](#facade)
- [响应结构](#响应结构)
- [API](#api)
- [业务码](#业务码)
- [数据格式化](#数据格式化)
- [异常处理](#异常处理)
- [配置参考](#配置参考)
- [自定义格式化](#自定义格式化)
- [常见问题](#常见问题)
- [开发](#开发)
- [变更记录](#变更记录)
- [贡献指引](#贡献指引)
- [许可](#许可)

## 特性

- 四个意图入口：`success()`、`redirect()`、`error()`、`fail()`，参数顺序统一
- `html()` 模板入口：使用 `think-view` 渲染模板，合并宿主视图配置，留空使用内置默认模板，不套用 JSON 响应结构
- `json()` 原始入口：直接编码原始数据，不套用五字段结构，供第三方回调等特殊场景使用
- 固定五字段响应：`status`、`code`、`message`、`data`、`error`
- 3 位 HTTP 状态码与 6 位业务码，业务码前三位决定 HTTP 状态
- 内置基础业务码 `ResponseCode`：19 个常用码值与中文文案，开箱即用
- 业务码解析只有一条路径，默认 `strict`，非法码与意图不匹配直接抛异常
- 枚举消息、语言包与 `BackedEnum` 业务码
- 统一格式化 `Arrayable`、`JsonSerializable`、`toArray()` 对象与分页数据
- 构造函数注入与 IDE 友好 Facade 双入口
- 异常解析独立为 `ExceptionMapper`，处理器只做协商与委托
- 服务无状态，适用于 Think-Swoole 常驻内存场景

## 环境

| 依赖 | 版本 |
| --- | --- |
| PHP | `>=8.4` |
| ThinkPHP | `^8.1` |
| `ext-json` | 必需 |
| `ext-mbstring` | 必需 |
| `topthink/think-view` | `^2.0` |
| `initearth/think-enums` | `^2.0` |

`initearth/think-enums` 使用稳定 tag 约束，不锁定提交哈希；不提交 `composer.lock`，CI 使用 `composer update` 解析满足约束的最新稳定版本。

`html()` 使用 `topthink/think-view` 的 `think` 模板驱动；未配置 `template_path` 时，相对模板与内置默认模板都从本包的 `resources` 目录解析。

## 安装

```bash
composer require initearth/think-response
php think service:discover
```

配置发布是可选操作；不发布时使用包内 `src/config.php` 默认配置即可正常运行：

```bash
php think vendor:publish
```

检查解析结果：

```bash
php think response:config
```

## 启用指引

安装不等于启用。本包默认只注册容器绑定与 `response:config` 命令，以下能力按需手动开启：

| 能力 | 默认状态 | 开启方式 |
| --- | --- | --- |
| 统一响应结构与业务码 | 可用 | 注入 `Response` 或使用 Facade，无需额外配置 |
| 自定义异常响应 | 关闭 | 发布配置后设置 `exception.enable => true` |
| 全局中间件 | 不注册 | 本包不提供全局中间件；如需拦截请在宿主 `middleware.php` 中手动挂载 |
| 事件监听 | 不注册 | 只注册服务，不监听宿主业务事件 |
| 注解扫描 | 不注册 | 本包不使用注解 |
| HTML 模板 | 可用 | `html()` 使用内置 `resources/response.html`，可通过 `template_path` 覆盖 |

异常响应开启前，宿主项目原有的 `think\exception\Handle` 不会被替换；开启后请确认 `json_mode` 与 `map` 规则符合预期。

接管策略由 `exception.handler` 决定：

| 值 | 行为 |
| --- | --- |
| `auto`（默认） | 宿主未绑定 `think\exception\Handle` 时接管；宿主已绑定则跳过并记录告警，不静默覆盖 |
| `replace` | 始终接管，覆盖宿主已有绑定并记录告警 |
| `skip` | 完全不接管，保留宿主原有处理器 |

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

### 公开 API

| 类型 | FQCN |
| --- | --- |
| `Response` | `Initearth\ThinkResponse\Response` |
| `facade\Response` | `Initearth\ThinkResponse\facade\Response` |
| `JsonResponse` | `Initearth\ThinkResponse\http\JsonResponse` |
| `Service` | `Initearth\ThinkResponse\Service` |
| `Formatter` | `Initearth\ThinkResponse\contract\Formatter` |
| `EnumLabeler` | `Initearth\ThinkEnums\contract\EnumLabeler` |
| `DescribedEnum` | `Initearth\ThinkResponse\contract\DescribedEnum` |
| `ResponsiveException` | `Initearth\ThinkResponse\contract\ResponsiveException` |
| `CodePolicy` | `Initearth\ThinkResponse\enums\CodePolicy` |
| `EnumOutput` | `Initearth\ThinkResponse\enums\EnumOutput` |
| `ExceptionHandlerPolicy` | `Initearth\ThinkResponse\enums\ExceptionHandlerPolicy` |
| `ExceptionJsonMode` | `Initearth\ThinkResponse\enums\ExceptionJsonMode` |
| `ResponseIntent` | `Initearth\ThinkResponse\enums\ResponseIntent` |
| `ResponseStatus` | `Initearth\ThinkResponse\enums\ResponseStatus` |
| `ResponseCode` | `Initearth\ThinkResponse\enums\ResponseCode` |
| `Code` | `Initearth\ThinkResponse\value\Code` |
| `ResponseConfig` | `Initearth\ThinkResponse\value\ResponseConfig` |
| `ResponseContext` | `Initearth\ThinkResponse\value\ResponseContext` |
| `DefaultConfig` | `Initearth\ThinkResponse\value\DefaultConfig` |
| `ExceptionConfig` | `Initearth\ThinkResponse\value\ExceptionConfig` |
| `ExceptionMapping` | `Initearth\ThinkResponse\value\ExceptionMapping` |
| `ExceptionContext` | `Initearth\ThinkResponse\value\ExceptionContext` |
| `ResponseException` | `Initearth\ThinkResponse\exception\ResponseException` |
| `Handle` | `Initearth\ThinkResponse\exception\Handle` |

### 方法签名

四个意图方法参数顺序一致：`(mixed $payload, string $message, BackedEnum|int $code, array $headers, array $options)`。`html()` 为模板入口：`(string $template, array $vars, BackedEnum|int $code, array $headers, array $options)`，通过 `think-view` 渲染 `text/html` 响应，不套用五字段结构；`$template` 留空时渲染内置默认模板。`json()` 为原始数据入口：`(mixed $data, BackedEnum|int $code, array $headers, array $options)`，不做格式化，直接把 `$data` 编码为 JSON 响应体，同样不套用五字段结构。

```php
public function __construct(
    public private(set) Formatter $formatter,
    private readonly ResponseFactory $responses,
    private readonly ResponseConfig $config
);
public function success(mixed $data = null, string $message = '', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;
public function redirect(mixed $data = null, string $message = '', BackedEnum|int $code = 302, array $headers = [], array $options = []): JsonResponse;
public function error(mixed $errors = null, string $message = '', BackedEnum|int $code = 400, array $headers = [], array $options = []): JsonResponse;
public function fail(mixed $errors = null, string $message = '', BackedEnum|int $code = 500, array $headers = [], array $options = []): JsonResponse;
public function html(string $template = '', array<string, mixed> $vars = [], BackedEnum|int $code = 200, array<string, mixed> $headers = [], array<string, mixed> $options = []): View;
public function json(mixed $data = null, BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;
```

签名按类型短名书写：`Formatter` 指 `Initearth\ThinkResponse\contract\Formatter`，`ResponseFactory` 指 `Initearth\ThinkResponse\support\formatting\ResponseFactory`，`ResponseConfig` 指 `Initearth\ThinkResponse\value\ResponseConfig`，`JsonResponse` 指 `Initearth\ThinkResponse\http\JsonResponse`，`View` 指 `think\response\View`。完整签名见 [文档站 · API 参考](https://initearth.github.io/think-response/api/)。

```php
$this->response->success(User::select(), '获取成功', 200000);
$this->response->redirect(['url' => '/users/1'], '已迁移', 302, ['Location' => '/users/1']);
$this->response->error(['email' => ['邮箱格式不正确']], '验证失败', 422001);
$this->response->fail(null, '删除失败', 500001);
$this->response->html('maintenance', ['message' => '维护中'], 503, ['Retry-After' => '3600']);
$this->response->html('', ['title' => '通知', 'message' => '升级中']);
$this->response->json(['ticket' => 'wx123']); // 响应体即 {"ticket":"wx123"}
```

`$template` 为相对模板名（可省略 `.html` 后缀）时从 `template_path` 解析，为绝对路径时直接使用。模板渲染会合并宿主 `config/view.php` 的视图配置，只有 `view_path` 由本包决定；模板引擎实例在进程内复用。`html()` 的 `code` 同样支持 `BackedEnum` 与业务码（取 HTTP 状态部分），默认 `strict` 策略下非法码会抛出包异常 `ResponseException`（兼容 `InvalidArgumentException` 捕获）；需要旧的归一化行为时显式配置 `'code_policy' => 'coerce'`。

## 业务码

- 3 位码：直接使用 HTTP 状态码，如 `200`、`422`
- 6 位码：`HTTP 状态码前三位 + 三位业务编号`，如 `401005`、`200101`

业务码解析默认 `strict`，意图不匹配直接抛 `ResponseException`。可用的状态码由 `HttpStatusCode` 定义（100–511 的常用子集），6 位码前三位必须是其中的状态码。

内置 `Initearth\ThinkResponse\enums\ResponseCode` 提供 19 个常用基础业务码与中文文案，无需建枚举文件即可直接使用：

```php
use Initearth\ThinkResponse\enums\ResponseCode;

$this->response->success($data, '', ResponseCode::SUCCESS);
$this->response->error($errors, '', ResponseCode::TOKEN_EXPIRED);
$this->response->fail(null, '', ResponseCode::SERVER_ERROR);
```

内置 `HttpStatusCode` 枚举、内置业务码、自定义枚举、本地化描述与消息回退顺序见 [文档站 · 业务码](https://initearth.github.io/think-response/guide/codes)。

自 `initearth/think-enums` 1.3 起，`HttpStatusCode` 内置常用状态码的中文文案：业务码落在 2xx–5xx 且未配置任何文案时，提示语直接取该内置文案（如 `404001` → 「请求的资源不存在」），需要其它语言时在语言包中按 case 名覆盖即可。

## 数据格式化

`Formatter` 递归处理 `Arrayable`、`JsonSerializable`、带 `toArray()` 的对象及嵌套数组，最大深度 64。空数据输出 `{}`，分页数据固定输出为 `data.data` 与 `data.meta.pagination`。顶层结构始终只有五个字段。

细节见 [文档站 · 数据格式化](https://initearth.github.io/think-response/guide/formatting)。

## 异常处理

内置处理器默认关闭（`exception.enable => false`），安装不会接管 `think\exception\Handle`。显式开启后按 `json_mode`（`negotiate` / `always` / `never`）决定哪些请求返回 JSON，`map` 按继承距离匹配异常，`handler`（`auto` / `replace` / `skip`）决定是否接管宿主已绑定的异常处理器。

配置示例、`ResponsiveException` 实现方式见 [文档站 · 异常处理](https://initearth.github.io/think-response/guide/exception)。

## 配置参考

| 配置 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `enum` | `string` 或 `array` | `null` | 业务码枚举类名或类名数组 |
| `ResponseContext` | 请求级 | `enums` | 语言包分组由请求参数 `locale` 或请求头 `X-Response-Locale` 指定 |
| `code_policy` | `string` | `strict` | `strict` / `coerce` |
| `enum_output` | `string` | `value` | `value` / `description` / `label_value` |
| `template_path` | `string` | `''` | `html()` 模板根目录，留空使用包内置 `resources` |
| `messages` | `array` | `200` / `500` 中文消息 | 完整业务码对应消息，整块替换包内默认值 |
| `default_message` | `array` | 成功/错误/失败中文 | 兜底消息，整块替换包内默认值 |
| `exception.enable` | `bool` | `false` | 是否接管默认异常处理器，需显式开启 |
| `exception.handler` | `string` | `auto` | `auto` / `replace` / `skip`，异常处理器接管策略 |
| `exception.json_mode` | `string` | `negotiate` | `negotiate` / `always` / `never` |
| `exception.debug` | `bool` 或 `null` | `null` | 是否暴露异常原始消息，`null` 跟随 `app.debug` |
| `exception.map` | `array` | 见配置文件 | 异常类到响应规则的映射，完整替换默认规则 |

完整默认值见 `src/config.php`。

## 自定义格式化

容器绑定 `Formatter` 契约即可替换默认实现；`Response` 与 `ResponseFactory` 也可在容器中重绑。契约细节见 [文档站 · 数据格式化](https://initearth.github.io/think-response/guide/formatting)。

## 常见问题

摘要与排查思路见 [文档站 · 常见问题](https://initearth.github.io/think-response/guide/faq)，涵盖异常响应未生效、配置发布、`html()` 模板路径、替换实现、TP8.1 对象参数等场景。
## 开发

```bash
composer check
```

`composer check` 一次跑完：`composer validate --strict`、CHANGELOG 同步校验、公开 API 表校验、PHPUnit（core / integration 两组）、API 文档签名校验、PHPStan Level 9 + strict-rules、PHP-CS-Fixer（PSR-12）。

CI 在 PHP 8.4 / 8.5 矩阵下执行同一条 `composer check`，并额外运行四道独立门禁：

| 门禁 | 内容 |
| --- | --- |
| `coverage` | PHP 8.4 + pcov 生成 Clover 报告，语句 / 方法 / 条件覆盖率不得低于 `composer coverage:check` 的阈值 |
| `lowest` | `composer update --prefer-lowest` 后跑测试，验证最低依赖组合可用 |
| `security` | `composer audit` 审计 PHP 依赖，`npm audit` 审计文档站开发依赖 |
| `docs` | 文档站构建校验，PR 与 main 均触发 |

覆盖率阈值可用 `composer coverage:calibrate` 按实测值校准。

## 变更记录

见 [CHANGELOG.md](CHANGELOG.md)。

## 贡献指引

提交前执行 `composer check`，并确认 `npm run docs:build` 通过。新增公开方法、配置键与事件名视为稳定契约，变更需保持向后兼容并同步更新 CHANGELOG。

- **CHANGELOG**：PR 必须修改 `CHANGELOG.md` 的 `Unreleased` 段；无需记录时添加 `skip-changelog` 标签。
- **依赖锁定**：本包是库，`composer.lock` 不纳入版本库（遵循 Composer 官方约定）；CI 每次以 `composer update` 解析依赖并对解析结果做审计。
- **版本号**：`X.Y.Z` 格式且不带 `v` 前缀；打标签时统一加前缀，形如 `v7.2.0`，发版工作流与 CHANGELOG 链接沿用同一约定。
- **发版**：通过 `release` 工作流手动触发并填写目标版本号；工作流会校验版本格式、校验标签未重复、跑完门禁后自动提版 CHANGELOG、打标签并推送。

## 许可

Apache-2.0
