# 变更日志

本项目遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [2.0.0] - 2026-12-02

本次发布包含多项破坏性变更，详见 [UPGRADE.md](UPGRADE.md)。

### 破坏性变更

- 移除 phpDocumentor 文档生成链路：`docs/`、`.phpdoc/`、`phpdoc.dist.xml` 及 `composer.json` 中的文档依赖、脚本和 advisory 配置。
- 精简公开 API：移除 `created()`、`accepted()`、`ok()`、`localize()`、`noContent()`、`errorBadRequest()`、`errorUnauthorized()`、`errorForbidden()`、`errorNotFound()`、`errorMethodNotAllowed()`、`errorInternal()` 等快捷方法，统一使用 `success()` / `fail()` 加参数表达。
- 移除 HTML 跳转子系统及 `src/tpl/dispatch_jump.html`；需要跳转时通过 `success()` 的 `Location` 响应头实现。
- 移除旧配置键：`jump`、`paginate_key`、`enumMessage`、`fromCase`。
- 分页列表键改为 `fields.data.data` / `fields.data.meta`，不再使用独立的 `paginate_key`。
- `Formatter` 契约调整为 `success()`、`fail()`、`format()`、`paginate()`，默认实现拆分为消息解析、数据归一化、分页格式化、字段映射与响应工厂。
- 异常处理器统一为 `Initearth\ThinkResponse\Exception\Handle`，支持 `ResponsiveException`、`exception.map_merge` 与 `exception.debug_detail`。
- 最低要求提升至 PHP `>=8.4`、ThinkPHP `^8.1`、`initearth/think-enum ^1.0`。

### 新增

- `examples/`：可复制进 ThinkPHP 8 应用的调试示例，覆盖成功、失败、分页、枚举消息、异常与严格码。
- `CHANGELOG.md` 与 `UPGRADE.md`。
- 配置归一化：`error_code` 支持数字字符串（如 `.env` 中的 `200` / `500`），`strict_code` 与字段 `show` 支持常见布尔字符串。
- 严格码异常文案改为按 `1xx/2xx/3xx` 与 `4xx/5xx` 描述，与实际状态码分类一致。

### 修复

- 修正 README 中 `success()` / `fail()` 的返回值类型为 `JsonResponse`。
- CI 的 PHP lint 步骤覆盖 `examples/`。

## [1.2.0] 及以前

历史版本请查看 Git 标签与提交记录。2.0.0 之前的配置与 API 与当前版本不兼容，请按 [UPGRADE.md](UPGRADE.md) 迁移。
