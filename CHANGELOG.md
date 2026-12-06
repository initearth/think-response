# Changelog

本项目所有显著变更均记录于此。格式参考 [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)，版本号遵循 [Semantic Versioning](https://semver.org/spec/v2.0.0.html)。

## [Unreleased]

## [7.1.0] - 2026-12-07

### Fixed

- `EnumLookup::case()` 不再对 string-backed 枚举抛出异常：改为直接读取 backing value，不再经过要求整型 backing 的 `Code::value()`。
- 1xx 业务码不再返回协议层描述（如「继续」）：1xx 不承载业务语义，`MessageResolver` 直接回落到 `default_message`。
- 枚举文案读取统一做异常防护：语言包缺失或严格模式抛异常时按「未命中」处理，响应渲染不再中断（覆盖 `EnumLookup::label()`、`Status::message()` 与 `DescribedEnum::responseDescription()`）。
- `EnumLabelerAdapter` 改为透传上游 `EnumI18n::tryLabel()`：不再通过字符串比较反推文案来源，译文内容恰好等于 case 名格式化结果时不再被误判为「未配置文案」，非 ASCII case 名也不再因大小写规则差异而漏判。
- `TemplateView` 此前丢弃宿主 `config/view.php` 的视图配置：现合并宿主配置（视图目录名、模板后缀、编译缓存等），只有 `view_path` 由本包决定，宿主 `view_path` 不再遮蔽内置模板。

### Changed

- 内部辅助类 `Initearth\ThinkResponse\support\ResponseCode` 重命名为 `support\EnumLookup`，把 `ResponseCode` 名称让给公开业务码枚举；该类未出现在公开 API 文档中。
- `MessageResolver` 的兜底文案改由 `ResponseStatus::MESSAGES` 提供，移除硬编码中文字面量。
- `examples/` 与文档站中的自定义业务码枚举由 `ResponseCode` 更命名为 `BizCode`，避免与包内公开枚举同名混淆。
- 异常处理器接管策略改为显式配置：新增 `exception.handler` 配置键与 `ExceptionHandlerPolicy` 枚举；默认 `auto` 在宿主已绑定 `think\exception\Handle` 时跳过接管并记录告警，不再静默覆盖宿主实现。
- `initearth/think-enums` 依赖约束由 `^1.2` 提升为 `^1.3`：使用上游 `tryLabel()` 与内置 HTTP 状态码中文文案。
- `EnumLookup::fallback()` 改用与上游一致的 `mb_convert_case(..., MB_CASE_TITLE, 'UTF-8')`，非 ASCII case 名的可读回退与上游保持一致。
- `ResponseFactory` 不再每次渲染新建模板视图：模板引擎实例在进程内复用，并在服务注册阶段作为容器单例发布。

### Added

- 新增公开枚举 `Initearth\ThinkResponse\enums\ResponseCode`：20 个 6 位基础业务码（2xx 成功 / 4xx 客户端错误 / 5xx 服务端错误）与内置中文文案，无需建枚举文件即可直接使用。
- 新增公开枚举 `Initearth\ThinkResponse\enums\ExceptionHandlerPolicy`：`AUTO` / `REPLACE` / `SKIP`，控制内置异常处理器是否接管宿主已绑定的 `think\exception\Handle`。
- 新增 `exception.handler` 配置键（`auto` / `replace` / `skip`），默认 `auto`。
- 新增 `EnumLookup::label()`：受控读取枚举文案，读取异常时返回 `null` 而不中断渲染。
- `ResponseStatus` 新增 `MESSAGES` 常量与 `defaultMessages()`，作为 `default_message` 配置缺省时的兜底文案。
- `php think response:config` 新增 `exception_handler` 输出，展示当前接管策略。
- 内置 HTTP 状态码中文文案改由上游 `HttpStatusCode::MESSAGES` 提供，并以漂移守卫测试锁定两包文案一致。
- 新增 `Initearth\ThinkResponse\value\DefaultConfig`：包内默认配置来源，进程内只解析一次并缓存。

### Performance

- `Code::parse()` 的业务码前缀只计算一次，不再在校验与取状态码时重复求值。
- 包内默认配置进程内只解析一次，不再每次构造 `ResponseConfig` 都重新载入 `src/config.php`。
- `EnumLookup::case()` 按枚举类建立值索引，避免每次查询遍历全部 case；索引键区分 int 与 string backing。

## [7.0.1] - 2026-12-06

### Added

- 新增 VitePress 文档站（`docs/`），按指南与 API 分目录收纳简介、环境、安装、快速开始、响应结构、业务码、格式化、异常处理、配置、FAQ 与 API 参考。
- 新增 `.github/workflows/docs.yml`，在推送 `v*` 标签时构建并发布到 `gh-pages`。
- 新增 `examples/` 可复制示例：业务码枚举、语言包、控制器、路由、自定义异常、自定义 Formatter 与配置示例。

## [7.0.0] - 2026-12-06

### Fixed

- `ExceptionConfig::fromArray()` 的兜底默认值由 `true` 改为 `false`，与 `src/config.php` 的非侵入默认保持一致。
- `EnumLabelerAdapter` 采用与上游 `EnumI18n` 一致的 `MB_CASE_TITLE` 回退算法，避免真实翻译被误判为未翻译。
- `JsonResponse::getContent()` 在状态码变更为 204/205 时返回空响应体，即使内容已被缓存。
- `RequestNegotiation` 收紧 `q` 值格式校验，畸形值（如 `q=1.2.3`）与越界值（如 `q=2`）按 0 处理。

### Changed

- **破坏性**：包命名空间统一小写化，默认配置迁至 `src/config.php`，并改用 `initearth/think-enums` 依赖。
- **破坏性**：发布配置路径为 `config/think_response.php`，枚举命名空间为 `Initearth\ThinkResponse\enums`。
- **破坏性**：`success()` / `error()` / `fail()` 分别映射 1xx–3xx / 4xx / 5xx；移除 `http_status` 配置与 `HttpStatusPolicy` 枚举。
- **破坏性**：枚举描述统一经 `EnumLabeler` 契约与 `EnumLabelerAdapter`（基于 think-enums 的 `EnumI18n`）。
- **破坏性**：`html()` 改为接收模板路径与模板变量，不再直接输出原始 HTML。
- **破坏性**：统一响应管线与异常映射：适配 think-enums 新命名空间，简化 formatter 与 response 契约，集中化异常映射与内容协商。
- 对齐 ThinkPHP 8.1 第三方扩展包开发标准：默认配置由 `src/config/think_response.php` 移至 `src/config.php`，`extra.think.config` 映射同步更新。
- 内置 HTML 模板由 `src/template/` 迁移至 `resources/`，资源路径统一使用 `__DIR__` 相对定位。
- 异常响应改为显式开启：`exception.enable` 默认 `false`，安装不再接管宿主项目的 `think\exception\Handle`。
- 包内自定义异常统一继承 `Initearth\ThinkResponse\exception\ResponseException`，兼容既有 `InvalidArgumentException` / `LogicException` 捕获。
- 测试拆分为 `tests/core` 与 `tests/integration` 两组，新增 `tests/TestCase.php` 公共基类。
- `phpunit.xml` 更名为 `phpunit.xml.dist`，覆盖率范围指向 `src`。
- PHP 版本约束由 `^8.4` 调整为 `>=8.4`；`initearth/think-enums` 由固定提交改为稳定约束 `^1.2`；CI 增加 PHP 8.4 / 8.5 矩阵。
- README 增加「安装不等于启用」说明、手动启用指引、配置类型列、常见问题与贡献指引。

### Added

- 新增 `CHANGELOG.md`。
- 声明 `ext-mbstring` 运行依赖。

### Performance

- `MessageResolver::resolve()` 缓存枚举 case 匹配结果，避免对同一业务码重复扫描枚举列表。
- `ExceptionMapper` 在构造时预计算映射类的接口标记，避免每次匹配调用 `interface_exists()`。

[Unreleased]: https://github.com/initearth/think-response/compare/v7.1.0...HEAD
[7.1.0]: https://github.com/initearth/think-response/releases/tag/v7.1.0
[7.0.1]: https://github.com/initearth/think-response/releases/tag/v7.0.1
[7.0.0]: https://github.com/initearth/think-response/releases/tag/v7.0.0
