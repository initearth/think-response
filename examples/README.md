# ThinkPHP 8.1 示例

本目录位于仓库 `examples/`。示例可直接复制到消费方项目，**不参与 Composer 自动加载，也不属于测试套件**。

文件与 ThinkPHP 项目路径的对应关系：

| 示例文件 | 复制到项目中的位置 | 作用 |
| --- | --- | --- |
| `ResponseCode.php` | `app/enum/ResponseCode.php` | 定义 6 位业务码并实现 `EnhancedEnum` |
| `lang/zh-cn/enums.php` | `lang/zh-cn/enums.php` | 中文业务码描述语言包 |
| `lang/en/enums.php` | `lang/en/enums.php` | 英文业务码描述语言包 |
| `controller/UserController.php` | `app/controller/UserController.php` | 注入 `Response`，演示四种意图与 `html()` |
| `route/app.php` | `route/app.php` | 注册 `/users`、`/users/show` 与 `/users/html` |
| `exception/BusinessException.php` | `app/exception/BusinessException.php` | 实现 `ResponsiveException` 的自定义异常 |
| `support/CustomFormatter.php` | `app/support/CustomFormatter.php` | 自定义 `Formatter` 契约实现 |
| `config/think_response.php` | `config/think_response.php` | 发布后的完整配置示例 |

接入步骤：

```shell
composer require initearth/think-response
php think service:discover
php think vendor:publish
```

复制上述文件后访问：

- `/users`：返回统一的成功响应
- `/users/show`：返回 4xx 错误响应
- `/users/html`：使用内置模板返回 HTML 页面

`config/think_response.php` 中演示了异常处理器开启方式。若不启用异常响应，可不复制该文件——包内 `src/config.php` 提供完整默认配置。`CustomFormatter.php` 是可选示例，仅在需要替换默认格式化逻辑时复制并在服务中绑定。
