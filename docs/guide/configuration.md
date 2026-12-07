---
description: think-response 全部配置项、类型、默认值与含义。
---

# 配置参考

未发布配置时使用包内 `src/config.php` 的默认值。发布配置后文件位于 `config/think_response.php`。

## 配置项

| 配置 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `enum` | `string` 或 `array` | `null` | 业务码枚举类名或类名数组；可登记内置 `Initearth\ThinkResponse\enums\ResponseCode` |
| `ResponseContext` | 请求级 | `enums` | 语言包分组由请求参数 `locale` 或请求头 `X-Response-Locale` 指定 |
| `code_policy` | `string` | `strict` | `strict` / `coerce` |
| `enum_output` | `string` | `value` | `value` / `description` / `label_value` |
| `template_path` | `string` | `''` | `html()` 模板根目录，留空使用包内置 `resources`；宿主 `config/view.php` 的其余视图配置继续生效 |
| `messages` | `array` | `200` / `500` 中文消息 | 完整业务码对应消息，整块替换包内默认值 |
| `default_message` | `array` | 成功/错误/失败中文 | 兜底消息，整块替换包内默认值 |
| `exception.enable` | `bool` | `false` | 是否接管默认异常处理器，需显式开启 |
| `exception.handler` | `string` | `auto` | `auto` / `replace` / `skip`，异常处理器接管策略 |
| `exception.json_mode` | `string` | `negotiate` | `negotiate` / `always` / `never` |
| `exception.debug` | `bool` 或 `null` | `null` | 是否暴露异常原始消息，`null` 跟随 `app.debug` |
| `exception.map` | `array` | 见配置文件 | 异常类到响应规则的映射，完整替换默认规则 |

## 读取解析结果

```bash
php think response:config
```

命令会打印 `code_policy`、`enum_output`、`enums` 数量、异常处理开关、接管策略与映射条数；键名按列对齐，冒号落在同一列，便于逐行比对。

## 校验规则

配置在 `Service::register()` 阶段解析为只读值对象，非法值会抛 `ResponseException`：

- `enum` 必须是 `int` backed enum 类名或类名列表
- `code_policy` 必须是 `strict` 或 `coerce`
- `enum_output` 必须是 `value`、`description` 或 `label_value`
- `exception.enable` / `debug` 必须是布尔值（`debug` 可为 `null`）
- `exception.handler` 必须是 `auto`、`replace` 或 `skip`
- `exception.map` 中的键必须是 `Throwable` 子类
- 未知配置键会被拒绝

::: warning 完整替换
`messages`、`default_message` 与 `exception.map` 一旦在宿主配置中给出，都会完整替换包内默认规则，而不是按键合并。需要保留默认规则时请在配置中一并声明。
:::

::: tip 升级提示
`messages` 与 `default_message` 现改为整块替换。若宿主此前只声明了部分业务码消息（例如仅写 `200`），包内默认的 `500` 消息不再自动合并进来，该业务码会回落到内置 HTTP 状态码描述（如 500 → 「服务器内部错误」）。需要保留默认项时，请把 `500 => '操作失败'` 一并写回配置。
:::

## 下一步

- [业务码](./codes.md)
- [异常处理](./exception.md)
