---
description: PHP 8.4、ThinkPHP 8.1 与扩展依赖的环境要求。
---

# 环境要求

安装前请确认运行环境满足下表，否则 Composer 会在依赖解析阶段拒绝安装。

## 版本矩阵

| 项目 | 最低版本 | 推荐版本 | 说明 |
| --- | --- | --- | --- |
| PHP | 8.4 | 8.4 | 使用只读类、属性钩子与类型常量等语法 |
| `topthink/framework` | 8.1 | 8.1 | 用于容器、响应、服务发现与异常处理器 |
| `ext-json` | 必需 | 必需 | JSON 响应编码 |
| `ext-mbstring` | 必需 | 必需 | 枚举描述回退的 `MB_CASE_TITLE` 转换 |
| `topthink/think-view` | 2.0 | 2.0 | `html()` 模板渲染 |
| `initearth/think-enums` | 2.0 | 2.0 | 内置 HTTP 状态码、内置中文状态文案、`EnumLabeler` 契约与多语言描述 |
| Node（仅文档/开发） | 20.19 | 24 | VitePress 构建 |

## 框架兼容

- **仅支持 ThinkPHP 8.1+**：`composer.json` 强制依赖 `topthink/framework ^8.1`
- 服务发现会注册 `Initearth\ThinkResponse\Service`，绑定响应与格式化契约
- 非 ThinkPHP 项目会被 Composer 拒绝安装

## 检查环境

```bash
php -v
composer show topthink/framework
php -m | grep -E 'json|mbstring'
```

::: warning PHP 8.3 及以下
`composer.json` 将 PHP 约束为 `>=8.4`。PHP 8.3 及以下无法通过 `composer require` 安装。
:::

## 下一步

- [安装](./installation.md)
- [快速开始](./quickstart.md)
