# 从 1.x 升级到 2.0

2.0.0 是破坏性版本。请按以下顺序迁移。

## 1. 更新依赖

```bash
composer require initearth/think-response:^2.0
```

最低运行环境：PHP `>=8.4`、ThinkPHP `^8.1`、`initearth/think-enum ^1.0`。

## 2. 替换快捷方法

所有响应统一通过 `Response::success()` / `Response::fail()` 表达，业务码请使用自己的 6 位业务码。

| 1.x 用法 | 2.0 用法 |
| --- | --- |
| `Response::created($data, $message)` | `Response::success($data, $message, 201001, ['Location' => '/resource/1'])` |
| `Response::noContent()` | `Response::success([], '', 204)` |
| `Response::errorNotFound($message)` | `Response::fail($message, 404001)` |
| `Response::errorUnauthorized($message)` | `Response::fail($message, 401001)` |
| `Response::errorValidation($message, $errors)` | `Response::fail($message, 422001, $errors)` |

不再提供 `created()`、`accepted()`、`ok()`、`localize()`、`noContent()` 及 `error*()` 系列方法。

## 3. 迁移配置

发布或复制新的 `config/response.php`，重点检查以下变化：

| 旧配置 | 2.0 配置 |
| --- | --- |
| `paginate_key` | `fields.data.data.alias` |
| `enumMessage` / `fromCase` | `enum`、`locale`、`messages` 与 `DescribedEnum` |
| `jump` | 删除；用 `success()` 的 `Location` 响应头 |
| 顶层异常配置 | 统一放入 `exception.*` |

字段别名支持点路径。修改顶层字段别名时，嵌套字段的点路径要同步修改。

## 4. 迁移业务码枚举

枚举需要是 `BackedEnum`，消息可通过以下任一方式提供：

- 实现 `Initearth\ThinkResponse\Contracts\DescribedEnum`；
- 或使用 `initearth/think-enum` 的 `EnhancedEnum` + `EnumEnhance`；
- 或在 `messages` / 语言包中配置。

语言包键名格式保持不变：

```php
strtolower($locale) . '.' . EnumClass . '.i:' . $value
```

字符串值枚举使用 `.s:` 前缀。

## 5. 迁移异常处理

应用未绑定自定义异常处理器时，本包会自动接管 `think\exception\Handle`。

已有自定义处理器时，可继承本包处理器：

```php
namespace app;

use Initearth\ThinkResponse\Exception\Handle as ResponseHandle;

class ExceptionHandle extends ResponseHandle
{
}
```

或设置 `exception.override = true` 强制替换；注意这会让应用自身的异常处理器失效。

`exception.map_merge = false` 时，`exception.map` 会完全替换内置映射；默认 `true` 为合并。

## 6. 严格码语义

- `error_code`：`false` / `0` 严格按业务码前三位返回 HTTP 状态；`200` / `500` 统一失败响应状态。
- `strict_code`：`true` 时非法业务码或意图不匹配的码抛 `InvalidArgumentException`；`false` 时降级为 `200` / `500`。
- 状态码分类：`1xx`、`2xx`、`3xx` 为 `success`；`4xx` 为 `error`；`5xx` 为 `fail`。

```php
Response::success([], '', 204);                 // 204 空响应体
Response::success(['id' => 1], '创建成功', 201001, ['Location' => '/users/1']);
Response::fail('数据不存在', 404001, ['id' => 999]);
```

## 7. 调试示例

将 `examples/` 中的文件复制到 ThinkPHP 8 应用即可调试响应结构、消息优先级、分页、异常与严格码。文件清单与路由对照见 [README.md](README.md#示例)。
