---
description: 安装 think-response、注册服务与验证最小可用示例。
---

# 安装

## Composer 安装

```bash
composer require initearth/think-response
php think service:discover
```

服务发现会把 `Initearth\ThinkResponse\Service` 注册到 ThinkPHP 应用。安装后默认只注册容器绑定与 `response:config` 命令，不会改变宿主项目的行为。

## 确认安装成功

```bash
composer show initearth/think-response
php think response:config
```

`response:config` 会打印解析后的配置，包括 `code_policy`、`enum_output`、注册的枚举与异常处理状态；请求级语言包分组不在该命令输出中。

## 可选：发布配置

配置发布是可选操作，不发布时使用包内 `src/config.php` 的默认配置即可正常运行：

```bash
php think vendor:publish
```

发布后配置文件位于 `config/think_response.php`。

## 最小接入

在控制器中注入响应服务：

```php
use Initearth\ThinkResponse\Response;

final class UserController
{
    public function __construct(private Response $response)
    {
    }

    public function index()
    {
        return $this->response->success(['id' => 1], '获取成功');
    }
}
```

或使用 Facade：

```php
use Initearth\ThinkResponse\facade\Response;

return Response::success(['id' => 1], '获取成功');
```

::: tip 异常处理默认关闭
安装不会接管 `think\exception\Handle`。需要统一异常响应时，请显式开启 `exception.enable`，详见 [异常处理](./exception.md)。
:::

## 下一步

- [快速开始](./quickstart.md) — 补上路由与语言包
- [配置参考](./configuration.md) — 查看全部配置项
