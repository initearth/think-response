# Changelog

本项目所有显著变更均记录于此。格式参考 [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)，版本号遵循 [Semantic Versioning](https://semver.org/spec/v2.0.0.html)。

## [Unreleased]

### Changed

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
