---
title: 版本说明
description: think-response 各版本的变更记录与升级提示。
---

# 版本说明

> 内容来自仓库根目录 [CHANGELOG.md](https://github.com/initearth/think-response/blob/main/CHANGELOG.md)，请勿直接编辑本页。

本项目所有重要变更都会记录在此文件。格式遵循 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，版本遵循 [Semantic Versioning](https://semver.org/lang/zh-CN/)。

## [Unreleased]

### Fixed

- `ExceptionConfig::fromArray()` 的兜底默认值由 `true` 改为 `false`，与 `src/config.php` 的非侵入默认保持一致。
- `EnumLabelerAdapter` 采用与上游 `EnumI18n` 一致的 `MB_CASE_TITLE` 回退算法，避免真实翻译被误判为未翻译。
- `JsonResponse::getContent()` 在状态码变更为 204/205 时返回空响应体，即使内容已被缓存。
- `RequestNegotiation` 收紧 `q` 值格式校验，畸形值（如 `q=1.2.3`）与越界值（如 `q=2`）按 0 处理。

### Changed

- 对齐 ThinkPHP 8.1 第三方扩展包开发标准：默认配置由 `src/config/think_response.php` 移至 `src/config.php`，`extra.think.config` 映射同步更新。
- 内置 HTML 模板由 `src/template/` 迁移至 `resources/`，资源路径统一使用 `__DIR__` 相对定位。
- 异常响应改为显式开启：`exception.enable` 默认 `false`，安装不再接管宿主项目的 `think\exception\Handle`。
- 包内自定义异常统一继承 `Initearth\ThinkResponse\exception\ResponseException`。
- 测试拆分为 `tests/core` 与 `tests/integration` 两组，新增 `tests/TestCase.php` 公共基类。
- `phpunit.xml` 更名为 `phpunit.xml.dist`，覆盖率范围指向 `src`。
- PHP 版本约束由 `^8.4` 调整为 `>=8.4`；`initearth/think-enums` 由固定提交改为稳定约束 `^1.2`；CI 增加 PHP 8.4 / 8.5 矩阵。
- 移除已上架 Packagist 的 `initearth/think-enums` 的 VCS 仓库配置。
- README 增加「安装不等于启用」说明、手动启用指引、配置类型列、常见问题与贡献指引。

### Added

- 新增 `CHANGELOG.md`。
- 新增 VitePress 文档站（`docs/`），按指南与 API 分目录收纳简介、环境、安装、快速开始、响应结构、业务码、格式化、异常处理、配置、FAQ 与 API 参考。
- 新增 `.github/workflows/docs.yml`，在推送 `v*` 标签时构建并发布到 `gh-pages`。
- 新增 `examples/` 可复制示例：业务码枚举、语言包、控制器、路由、自定义异常、自定义 Formatter 与配置示例。
- 声明 `ext-mbstring` 运行依赖。

### Performance

- `MessageResolver::resolve()` 缓存枚举 case 匹配结果，避免对同一业务码重复扫描枚举列表。
- `ExceptionMapper` 在构造时预计算映射类的接口标记，避免每次匹配调用 `interface_exists()`。
