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
| `EnumLabeler` | `EnumLabelerAdapter`（包装 think-enums 的 `EnumI18n`） |
| `Formatter` | `Initearth\ThinkResponse\support\Formatter` |
| `ArrayFormatter` | 同上 |
| `Response` | `Initearth\ThinkResponse\Response` |

## 异常处理

异常处理器仅在 `exception.enable === true` 时接管：

```php
protected function registerExceptionHandler(ResponseConfig $config): void;
```

默认关闭，安装不会替换 `think\exception\Handle`。开启后会把 `Handle` 绑定到容器并清除已有实例。

## 配置读取

```php
private function configArray(string $key): array;
```

从 `think\Config` 读取 `think_response` 键，只保留字符串键，然后交由 `ResponseConfig::fromArray()` 校验并合并默认值。

## 命令

```bash
php think response:config
```

打印解析后的配置摘要，用于排查配置未生效问题。

::: tip 非侵入原则
Service 不会自动挂载全局中间件、监听业务事件或改写用户配置。
:::
