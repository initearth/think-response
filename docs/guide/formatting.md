---
description: 数据、枚举、分页对象的格式化规则与自定义 formatter。
---

# 数据格式化

## 支持的数据类型

`Formatter` 递归处理以下类型：

- 数组与标量
- `think\contract\Arrayable`
- `JsonSerializable`
- 带 `toArray()` 方法的对象
- `BackedEnum` 枚举实例
- `think\Paginator` 分页对象

最大递归深度为 64，超出时抛 `ResponseException`。

## 空值处理

空数据统一输出 `{}`，而不是 `null` 或 `[]`：

```php
$this->response->success(null, '无数据');
```

```json
{
  "status": "success",
  "code": 200,
  "message": "无数据",
  "data": {},
  "error": {}
}
```

## 枚举输出

`enum_output` 控制 `data`、`error` 中枚举实例的输出方式：

| 值 | 输出 |
| --- | --- |
| `value`（默认） | `200101` |
| `description` | `"登录成功"` |
| `label_value` | `{ "label": "登录成功", "value": 200101 }` |

描述来自语言包或枚举自带的 `defaultMessages()`，回退为格式化后的 case 名。

## 分页数据

分页对象固定输出为 `data.data` 与 `data.meta.pagination`：

```json
{
  "status": "success",
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": [{ "id": 1 }],
    "meta": {
      "pagination": {
        "count": 1,
        "per_page": 15,
        "current_page": 1,
        "last_page": 1,
        "total": 1,
        "total_pages": 1,
        "has_more": false,
        "links": { "previous": null, "next": null }
      }
    }
  },
  "error": {}
}
```

自定义分页器未实现 `total()`、`lastPage()` 或 `getUrlRange()` 时，对应字段降级为 `null`，不影响主体数据；`count()`、`listRows()`、`currentPage()` 不可用时分别回落为 `0`、`0`、`1`。

## 自定义格式化

容器绑定 `Formatter` / `ArrayFormatter` 契约即可替换默认实现：

```php
use Initearth\ThinkResponse\contract\Formatter;

$this->app->bind(Formatter::class, \App\Support\ApiFormatter::class);
```

契约只有两个方法：

```php
public function format(Code $code, string $message, mixed $data = null, mixed $errors = null): array;
public function paginate(Paginator $paginator): array;
```

`ArrayFormatter` 继承 `Formatter`，便于其他包复用。
