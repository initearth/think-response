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
| `ResponseFactory` | 由配置解析出的只读实例（单例，模板视图实例在进程内复用） |
| `EnumLabeler` | `EnumLabelerAdapter`（包装 think-enums 的 `EnumI18n`） |
| `Formatter` | `Initearth\ThinkResponse\support\Formatter` |
| `ArrayFormatter` | 同上 |
| `Response` | `Initearth\ThinkResponse\Response` |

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

## 配置读取

```php
private function configArray(string $key): array;
```

从 `think\Config` 读取 `think_response` 键，只保留字符串键，然后交由 `ResponseConfig::fromArray()` 校验并合并默认值。

## 命令

```bash
php think response:config
```

打印解析后的配置摘要，用于排查配置未生效问题，包含异常处理开关、接管策略与映射条数。

::: tip 非侵入原则
Service 不会自动挂载全局中间件、监听业务事件或改写用户配置。
:::
