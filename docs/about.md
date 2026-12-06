---
description: think-response 的项目定位、设计原则与文档资源。
---

# 关于我们

`think-response` 是面向 ThinkPHP 8.1 的第三方 Composer 扩展包，由 initearth 维护。

## 项目定位

- 为 API 项目提供统一响应结构
- 把业务码语义与 HTTP 状态映射收敛到一处
- 保持非侵入：安装不改变宿主项目的中间件、路由、事件与异常处理
- 对齐 top-think 官方仓库的工程范式

## 设计原则

1. **非侵入** —— 所有可能影响宿主行为的 capabilities 都需显式开启
2. **零强制** —— 不强制发布配置、不强制执行迁移
3. **依赖克制** —— 只声明运行必需的扩展和包
4. **分层解耦** —— 核心逻辑可脱离容器测试，框架适配收敛到 Service
5. **契约稳定** —— 公开方法、配置键与异常类型一旦发布即视为稳定契约

## 相关资源

- [GitHub 仓库](https://github.com/initearth/think-response)
- [示例代码](https://github.com/initearth/think-response/tree/main/examples)
- [think-enums](https://github.com/initearth/think-enums) — 业务码枚举与多语言描述
- [ThinkPHP 官方文档](https://doc.thinkphp.cn/)
