---
description: Service 的注册行为、容器绑定与命令。
---

# Service

`Initearth\ThinkResponse\Service` 通过 Composer 的 `extra.think.services` 注册，是框架适配的唯一入口。

## 生命周期

```php
public function register(): void;
public function boot(): void;
```

- `register()`：解析配置、绑定容器契约、按需注册异常处理器
- `boot()`：注册 `response:config` 控制台命令

## 容器绑定

| 契约 | 实现 |
| --- | --- |
| `ResponseConfig` | 由配置解析出的只读实例 |
| `ResponseContext` | 每次解析时按请求参数/请求头构造的只读实例 |
| `ResponseFactory` | 由配置解析出的只读实例（单例，模板视图实例在进程内复用） |
| `EnumLabeler` | think-enums 的 `EnumI18n` 直接实现；不可用时降级为 `NullEnumLabeler` |
| `Formatter` | `Initearth\ThinkResponse\support\Formatter` |
| `ArrayFormatter` | 同上 |
| `Response` | `Initearth\ThinkResponse\Response` |

## 消息解析

显式传入的 `message` 优先于一切来源；留空时按三层链依次为：已登记枚举的语言包标签、业务码配置消息、枚举描述与默认语言包数据。内置状态文案通过枚举的 `defaultMessages()` 注册为默认语言包数据，`locale` 由当前请求的 `ResponseContext` 提供。

## 异常处理

异常处理器仅在 `exception.enable === true` 时接管：

```php
protected function registerExceptionHandler(ResponseConfig $config): void;
```

默认关闭，安装不会替换 `think\exception\Handle`。开启后按 `exception.handler` 策略决定是否绑定 `Handle`：

| 策略 | 宿主未绑定 `think\exception\Handle` | 宿主已绑定 `think\exception\Handle` |
| --- | --- | --- |
| `auto`（默认） | 接管 | 跳过接管并记录告警，不静默覆盖宿主绑定 |
| `replace` | 接管 | 覆盖宿主绑定并记录告警 |
| `skip` | 不接管 | 不接管 |

框架自身从不绑定 `think\exception\Handle`，因此判定为「宿主已绑定」即表示宿主在 `app/provider.php` 中自定义过异常处理器。告警通过 `think\facade\Log::warning()` 记录，日志不可用时静默跳过，不影响应用启动。

「宿主已绑定」的判定发生在 `register()` 执行那一刻：把绑定写在 `app/provider.php`（框架构造应用时即生效）或 `AppInit` 事件中都能被识别；写在更晚的时机，则 think-response 会先按 `auto` 接管，宿主随后的绑定再把处理器换回宿主实现。

## 枚举文案降级

`EnumLabeler` 的绑定在容器解析时直接返回 `EnumI18n`。`EnumI18n` 未绑定、绑定无效或解析抛错时，服务记录告警并降级为 `NullEnumLabeler`（恒返回 `null`），响应链路继续走内置 HTTP 状态码描述与 `default_message` 兜底，不会因为缺少枚举文案服务而整体失败。

## 配置读取

```php
private function configArray(string $key): array;
```

从 `think\Config` 读取 `think_response` 键，然后交由 `ResponseConfig::fromArray()` 校验并按整块替换语义合并默认值。

顶层键从完整配置读取：`think\Config::get()` 对单段键走 `pull(): array`，配置值为字符串等非数组类型时会抛 `TypeError`。读取后只接受字符串键——出现数字键等非法键时抛出 `ResponseException`，不再静默丢弃。

## 命令

```bash
php think response:config
```

打印解析后的配置摘要，用于排查配置未生效问题，包含异常处理开关、接管策略与映射条数。

::: tip 非侵入原则
Service 不会自动挂载全局中间件、监听业务事件或改写用户配置。
:::
