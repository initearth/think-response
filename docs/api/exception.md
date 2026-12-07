---
description: 包异常基类与异常处理器的公开行为。
---

# 异常

## ResponseException

`Initearth\ThinkResponse\exception\ResponseException` 是包内所有自定义异常的统一基类，继承 `InvalidArgumentException`。

```php
use Initearth\ThinkResponse\exception\ResponseException;

throw new ResponseException('Invalid response config.');
```

继承 `InvalidArgumentException`（其本身是 `LogicException` 子类）使既有代码中按 `InvalidArgumentException` / `LogicException` 捕获的写法保持兼容。

常见抛出场景：

- 配置键、类型或枚举类非法
- 业务码格式或意图不匹配
- 数据归一化深度超限或类型不支持
- 容器绑定缺失或响应构造失败

## Handle

`Initearth\ThinkResponse\exception\Handle` 继承 `think\exception\Handle`，仅在 `exception.enable => true` 且接管策略允许时接管默认处理器；策略语义见 [Service · 异常处理](./service.md#异常处理)。

```php
public function __construct(App $app, ResponseConfig $config, Response $response);
public function render($request, Throwable $e): Response;
```

`App` 指 `think\App`，构造函数中的 `Response` 指 `Initearth\ThinkResponse\Response`；`render()` 的返回类型 `Response` 指框架基类 `think\Response`。

处理顺序：

1. `HttpResponseException` 直接返回其响应
2. 按 `json_mode` 判断是否返回 JSON
3. 非 JSON 请求交还框架默认渲染
4. JSON 请求通过 `ExceptionMapper` 解析为统一响应

自定义异常响应可继承 `Handle` 并覆盖 `shouldReturnJson()`、`renderJson()` 或 `debugEnabled()`。

## ExceptionMapper

`Initearth\ThinkResponse\support\ExceptionMapper` 把异常解析为 `ExceptionContext`：

```php
public function map(Throwable $e, bool $debug): ExceptionContext;
```

匹配优先级：

1. `ResponsiveException`
2. `think\exception\HttpException`
3. `exception.map` 中按继承距离匹配的规则
4. `debug` 开启时的原始异常消息

缓存只追加，适用于常驻内存场景。
