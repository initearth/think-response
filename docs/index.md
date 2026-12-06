---
layout: home
description: 为 ThinkPHP 8.1 API 项目提供规范统一的响应数据结构、业务码语义与可选异常响应。

hero:
  name: think-response
  badge: PHP 8.4+ · ThinkPHP 8.1+
  text: 统一响应结构与业务码语义
  tagline: 安装不等于启用；按需开启，绝不接管宿主项目原有行为。
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/quickstart
    - theme: alt
      text: 在 GitHub 查看
      link: https://github.com/initearth/think-response

features:
  - title: 五字段响应
    details: status、code、message、data、error 固定结构，业务码前三位决定 HTTP 状态。
    link: /guide/response
  - title: 业务码语义
    details: 3 位 HTTP 码与 6 位业务码，strict 策略下意图不匹配直接抛异常。
    link: /guide/codes
  - title: 数据格式化
    details: 递归处理 Arrayable、JsonSerializable、枚举与分页数据，空数据统一输出 {}。
    link: /guide/formatting
  - title: 异常响应可选
    details: 默认不接管异常处理器，显式开启后按请求协商返回统一 JSON。
    link: /guide/exception

install:
  title: 快速安装
  commands:
    - composer require initearth/think-response
    - php think service:discover

status:
  - label: 稳定版本
    value: GitHub Releases
  - label: 运行环境
    value: PHP 8.4+
  - label: 框架支持
    value: ThinkPHP 8.1+
  - label: 开源协议
    value: Apache-2.0
---
