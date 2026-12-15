---
description: 安装、配置、异常、模板与常驻进程相关的常见问题。
---

# 常见问题

## 安装与启用

**Q：安装后异常没有变成统一 JSON？**

异常响应默认关闭。发布配置并设置 `exception.enable => true`；`negotiate` 模式仅对 JSON/AJAX 请求生效，可改用 `always` 验证。

**Q：开启了 `exception.enable` 但自定义异常处理器仍生效？**

默认的 `exception.handler => auto` 不会覆盖宿主已绑定的 `think\exception\Handle`，只会记录告警。需要统一接管时改为 `replace`，需要完全交还宿主时改为 `skip`。

**Q：不发布配置能用吗？**

可以。包内 `src/config.php` 提供完整默认配置，`extra.think.config` 只负责可选发布。

**Q：安装会改变项目原有行为吗？**

不会。本包默认只注册容器绑定与 `response:config` 命令，不挂载全局中间件、不监听业务事件、不接管异常处理器。

## 业务码

**Q：为什么 `success()` 传入 404 会抛异常？**

默认 `code_policy => strict` 要求业务码前三位与意图匹配。4xx 码用于 `error()`，需要旧的归一化行为时设置 `code_policy => coerce`。

**Q：`message` 留空时如何选择文案？**

按以下顺序回退：枚举标签（语言包 / 枚举自带文案）→ `messages` 配置 → 枚举描述 → HTTP 状态标签 / 内置 HTTP 描述 → `default_message`。详见 [业务码](./codes.md#本地化描述)。

**Q：语言包键该写完整类名还是短类名？**

推荐完整类名。短类名仅在无命名冲突时作为兜底。

## 模板

**Q：跳转页提示模板不存在？**

宿主可在 `template_path` 目录放 `dispatch_jump.html` 覆盖内置模板；未找到时回退到包内 `src/tpl/dispatch_jump.html`。模板文件需保持 `.html` 后缀。

**Q：宿主 `config/view.php` 的视图配置还生效吗？**

生效。模板渲染会合并宿主的视图配置（视图目录名、模板后缀、编译缓存等），只有 `view_path` 由 `template_path` 决定。

## 扩展与部署

**Q：如何替换默认格式化或响应实现？**

绑定 `Formatter` 契约即可；`Response` 与 `ResponseFactory` 也可在容器中重绑。不要直接修改包内文件。

**Q：支持 Think-Swoole 常驻内存吗？**

服务本身无状态。进程内缓存只追加不淘汰：异常映射的继承距离按异常类缓存，配置解析只在服务注册时执行一次，业务码前缀到 HTTP 状态码的映射与枚举类的查找方式也只解析一次。缓存条目数有界（状态码映射只收录上游已知的 HTTP 状态码，非法前缀不写入），不会被异常输入撑大。

**Q：ThinkPHP 8.1 的对象参数为什么没有自动实例化？**

TP8.1 中对象参数默认为 `null` 且不会自动实例化，需在调用方判空或通过容器 `make()` 获取。

**Q：文档站链接打不开？**

文档发布在站点根目录：`https://initearth.github.io/think-response/`。若打开后是 404，请确认 GitHub Pages 的 Source 为 `gh-pages` 分支、`/ (root)` 目录。
