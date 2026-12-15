---
title: 版本说明
description: think-response 各版本的变更记录与升级提示。
---

# 版本说明

> 内容来自仓库根目录 [CHANGELOG.md](https://github.com/initearth/think-response/blob/main/CHANGELOG.md)，请勿直接编辑本页。

本项目所有显著变更均记录于此。格式参考 [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)，版本号遵循 [Semantic Versioning](https://semver.org/spec/v2.0.0.html)。

## [Unreleased]

### Added

- 新增 `Response::json()` 原始数据入口：跳过 `Formatter` 直接编码 `$data`，供第三方回调等需要原始 JSON 负载的场景使用；`JsonResponse` 的负载类型放宽为 `mixed`。
- 新增 `Response::jumpSuccess()` / `Response::jumpError()` 跳转页入口：渲染 `src/tpl/dispatch_jump.html`，支持定时跳转、失败返回上一页、同源 Referer 回退与危险 URL 过滤。

### Removed

- **破坏性**：删除 `Response::html()` 模板入口与内置 `resources/response.html`；模板渲染能力仅保留在 `jumpSuccess()` / `jumpError()` 跳转页中。

## [9.0.0] - 2026-12-07

### Added

- `ResponseIntent` 成为唯一状态码分类入口，新增 `Code::intent()` / `Code::isFailure()`；`ResponseStatus` 仅描述响应载荷状态。
- 新增请求级 `ResponseContext`：消息解析使用的 `locale` 由当前请求提供，不再属于进程级配置。
- 消息解析拆为三层链：枚举标签、配置消息、枚举描述与默认语言包数据。

### Changed

- **破坏性**：枚举文案统一改用 think-enums 的 `Initearth\ThinkEnums\contract\EnumLabeler` 契约，删除本地同名契约与 `EnumLabelerAdapter`；`Service` 直接绑定 `EnumI18n`，不可用时降级为 `NullEnumLabeler`。
- **破坏性**：`locale` 从 `ResponseConfig` 移除；多语言响应需由当前请求上下文提供语言。
- `initearth/think-enums` 依赖约束由 `^1.3` 提升为 `^2.0`。
- 测试体系统一到 `tests/Support/TestHarness`，移除基于反射的白盒断言与重复的门禁状态测试。

### Removed

- **破坏性**：删除 `Initearth\ThinkResponse\contract\ArrayFormatter` 契约及 `Formatter::paginate()`；分页统一由 `Formatter::format()` 内部处理。
- **破坏性**：`ExceptionMapping::error` 改为三态值对象，删除 `hasError`；未配置 `error` 时不接管验证异常错误，显式 `error => null` 会抑制错误字段。

## [8.0.1] - 2026-12-07

### Fixed

- `ResponseFactory` 不再跨响应复用 `Cookie` 实例：容器 `make()` 会缓存实例，而 `Cookie` 持有当前 `Request` 与待发送 cookie 包，复用会让先前设置的 cookie 随后续响应重复下发；现在每次响应独立构造。
- `EnumLabelerAdapter` 缓存键纳入当前语言集：此前只用分组名+case 作为缓存键，多语言 API 或常驻进程切换语言后会返回上一语言的陈旧文案。兼容 think-enums < 1.4（无 `langset()` 访问器）时退化为旧行为。

## [8.0.0] - 2026-12-07

### Added

- `composer check` 聚合门禁：一次跑完 `composer validate --strict`、`changelog:check`、`test`、`analyse` 与 `cs-check`。
- `composer changelog:sync` / `composer changelog:check` / `composer changelog:release` 脚本：把根 `CHANGELOG.md` 同步到文档站版本说明，并提供发版提版能力。
- `tools/sync-changelog.php`：根 `CHANGELOG.md` 到文档站 `docs/changelog.md` 的确定性投影，支持 `--check` 只校验不写入，原子写入避免留下半截文件。
- `tools/release-changelog.php`：发版提版工具，把 `Unreleased` 段落提升为正式版本段、补齐版本链接并自动同步文档站。
- `tools/validate-version.php`：版本号格式校验入口，供发版工具复用。
- CI 门禁：PR 必须补充 `CHANGELOG.md` 的 `Unreleased` 条目（或打 `skip-changelog` 标签），并新增 `changelog:check` 校验步骤。
- 新增 `Initearth\ThinkResponse\support\NullEnumLabeler`：枚举文案服务不可用时的降级适配器，恒返回 `null`，让响应链路回落到内置 HTTP 状态码描述与 `default_message` 兜底。
- 新增 `tools/public-api.php`：公开类型清单，列出对外稳定契约的 24 个类型、文档位置与说明。
- 新增 `tools/check-public-api.php`：README 与文档站「公开类型」表必须与清单一致，支持 `--sync` 自动改写。
- 新增 `tools/check-api-docs.php`：API 文档中的公开方法签名必须与代码一致，拦截签名漂移、默认值漂移、缺失签名、未知枚举成员与公开常量缺失。
- 新增 `tests/core/ExamplesTest.php`：`examples/` 目录示例烟测，覆盖语法校验、分类完备性，以及枚举、异常、配置、语言包、控制器与自定义格式化器的可执行断言。
- 新增内部 `Initearth\ThinkResponse\support\HttpStatusCache`：业务码前缀 → HTTP 状态码、HTTP 状态码 → 响应状态的进程内缓存表；该类不在公开 API 清单内。
- 新增 `tools/check-coverage.php` 与 `tools/calibrate-coverage.php`：Clover 覆盖率报告校验与阈值校准建议。
- CI 新增四道独立门禁：覆盖率（PHP 8.4 + pcov，校验语句 / 方法 / 条件覆盖率阈值）、最低依赖（`composer update --prefer-lowest` 后跑测试）、依赖审计（`composer audit` 与 npm 审计策略）与文档站构建。
- 新增 `release` 工作流：手动指定版本号后校验版本格式与标签唯一性、跑完门禁、提版 CHANGELOG、打 `v{version}` 标签并推送 main。
- 新增 `release-drafter` 工作流与配置：按 Conventional Commits 标签自动归类发布说明，`v{version}` 统一命名。
- 新增 `dependabot` 配置：Composer、npm 与 GitHub Actions 依赖按周更新，依赖类 PR 自动带 `skip-changelog` 标签。
- 新增 PR 模板与 Issue 模板（缺陷反馈 / 功能建议）。
- 新增 `tools/check-npm-audit.mjs` 与 `security/audit-allowlist.json`：npm 依赖审计策略，按公告 ID 维护白名单并登记原因、复核日期与过期日期；公告出现可用修复、白名单过期或严重级别漂移时门禁失败。
- 新增 `tools/check-npm-audit.test.mjs`：审计策略自测（8 例），覆盖白名单命中、过期、不再命中、出现可用修复、严重级别不一致与未登记公告等分支。
- 新增 `tests/core/CoverageToolTest.php`：覆盖率门禁工具的回归测试（9 例），覆盖项目级指标解析、未采集指标跳过、阈值判定与参数校验。

### Changed

- 配置校验更严格：`think_response` 顶层出现数字键等非字符串键时抛出 `ResponseException`，此前会被静默丢弃。
- 移除 `Service::register()` 中无效的 `bind(Response::class, Response::class)`：容器在 abstract 与 concrete 相同时本就跳过绑定，该调用不产生任何效果。
- `composer check` 聚合门禁新增 `public-api:check` 与 `api:check` 两步；CI 同步新增「Public API check」与「API docs check」两个步骤。
- `docs/api/types.md` 补齐枚举与值对象的公开方法签名，`docs/api/response.md` 补 `JsonResponse` 签名，`docs/api/exception.md` 补 `Handle::__construct()` 与 `render()` 返回类型。
- README 新增「公开 API」类型表与构造函数签名；签名统一按类型短名书写，并注明短名对应的完整类名。
- PHPStan 分析范围新增 `examples/` 目录：示例代码同样受 level 9 与 strict-rules 约束。
- API 文档守卫把 `self` / `static` / `parent` 返回类型归一为声明类短名：PHP 8.5 起 `ReflectionMethod::getReturnType()` 会把 `self` 解析为真实类名，归一后门禁结果不随 PHP 版本漂移；`tools/check-public-api.php` 读取 `$argv` 改为空数组兜底，适配 PHP 8.5 不再保证该变量存在。
- `examples/controller/UserController.php` 的三个意图方法补齐返回类型；`examples/exception/BusinessException.php` 的 `responseMessage()` 收窄为 `string`。
- **破坏性**：`messages` 与 `default_message` 的配置合并语义由按键深合并改为整块替换，与 `exception.map` 的既有规则一致：宿主一旦给出这两个配置块，包内默认项不再按键合并。升级提示：此前只声明了部分业务码消息（例如仅写 `200`）的宿主，需把其余默认项一并写回配置，否则未声明的业务码会回落到内置 HTTP 状态码描述（如 500 → 「服务器内部错误」）。
- 内置 HTTP 状态码中文文案不再由本包维护副本：`Status::message()` 在枚举文案未命中时改为直接取自上游 `HttpStatusCode::MESSAGES`，两包文案不再各自维护、不会漂移。
- `php think response:config` 的输出改为按最长键动态对齐，所有行的冒号落在同一列，便于逐行比对。
- CI 收敛为单条 `composer check`：原先分散的校验步骤合并为一条聚合门禁，与本地执行方式一致，失败时仍可在日志中定位到具体步骤。
- 文档站工作流新增 PR 与 main 构建校验；tag 推送时构建产物经 artifact 传递给部署任务，部署内容与校验内容一致。
- CI 依赖安装由 `composer install` 改为 `composer update`：本包是库，`composer.lock` 不纳入版本库（遵循 Composer 官方约定），显式声明解析行为；依赖审计针对当次解析结果执行。
- npm 依赖审计由 `npm audit` 改为策略化审计：VitePress 依赖链上的 vite / esbuild 开发服务器类公告当前没有可用修复版本，按公告 ID 登记白名单并定期复核；未登记的高危公告、以及 strict 模式下的中危公告直接失败。
- PHP-CS-Fixer 规则补充 `strict_comparison`、`strict_param`、`no_superfluous_phpdoc_tags`、`ordered_class_elements`，并启用 risky 规则；覆盖率门禁的条件覆盖率门槛由 40% 提升至 50%。
- `composer archive` 通过 `.gitattributes` 排除 `vendor`：此前本地打包会把整个依赖树一并打进归档（4202 文件 / 112MB），现在归档仅含源码、配置、模板、文档与示例（78 文件 / 约 317KB）。

### Removed

- 移除 `Initearth\ThinkResponse\support\Status::MESSAGES` 常量（25 条 HTTP 状态码中文文案副本）：内置文案改由上游 `HttpStatusCode::MESSAGES` 提供。该类不在公开 API 清单内。
- 移除 `Initearth\ThinkResponse\support\Status` 类：三个方法是对 `Code` 的透传，唯一的 `message()` 逻辑已并入 `MessageResolver`。该类不在公开 API 清单内。

### Fixed

- `v7.1.0` 段落中的业务码计数由 20 更正为 19：`ResponseCode` 实际为 19 个 6 位码（2xx 成功 3 个、4xx 客户端错误 12 个、5xx 服务端错误 4 个）。
- `v7.0.0` 的性能条目改写为「单遍收集枚举 case 并复用」：原文描述的缓存从未实现，当期实现是把每轮两遍枚举扫描收敛为单遍收集复用。
- 文档站「契约与类型」页的值对象表述补充 `DefaultConfig` 例外：它含进程内静态缓存，并非 `final readonly`。
- `exception.map` 的 `code` 改为在配置期校验枚举 backing 类型：string-backed 枚举在 `strict` 下抛出 `ResponseException`（指明出问题的枚举类与 case），在 `coerce` 下回落为 500，不再拖到响应渲染阶段才暴露。
- `EnumI18n` 不可用时不再让整条响应失败：`Service` 记录告警并降级为 `NullEnumLabeler`，响应链路继续走内置兜底文案。
- `Service` 读取 `think_response` 配置改为从完整配置中取值：避开 `think\Config::get()` 单段键走 `pull(): array` 在配置值非数组时抛出的 `TypeError`，改为抛出可读的 `ResponseException`。
- `composer analyse` 显式指定 `--memory-limit=512M`：PHPStan 并行工作进程默认继承 `php.ini` 的 `memory_limit`，在 128M 上限的环境下会直接崩溃，门禁不再依赖本机 php.ini 配置。
- `PaginationFormatter` 读取「是否还有下一页」改为带兜底：老版本分页器（`topthink/think-orm` v3）没有 `hasMore()`，此前会直接抛致命错误；现在降级为按当前页与末页比较推导，两者都不可用时回落为 `false`。该问题由新增的最低依赖门禁发现。
- `PaginationFormatter` 读取分页器各项指标改为逐项兜底：`lastPage()` 在 `topthink/think-orm` v3 / v4 的简洁模式下直接抛 `DomainException`，此前会让整个响应失败；现在 `last_page` 与 `total_pages` 降级为 `null`，`count()` / `listRows()` / `currentPage()` 不可用时分别回落为 `0` / `0` / `1`，主体数据照常输出。
- `tools/check-coverage.php` 解析 Clover 报告时改为读取项目级汇总指标：此前取到的是首个文件的指标（如 41/41），会让覆盖率门禁形同虚设；没有采集到数据的指标（如驱动不提供分支覆盖时的条件覆盖率）现在显式标记为「未采集（跳过）」，不再按 100% 蒙混过关。
- `ResponseFactory` 不再缓存 `TemplateView` 实例：上游 `think\Template::fetch()` 以 `array_merge` 累积模板变量且从不清理，复用视图会让上一次渲染的变量泄漏到后续响应，并在常驻进程中持续增长。
- `exception.map` 显式配置 `error => null` 现在会抑制 `ValidateException` 的原始错误详情，不再被 `getError()` 覆盖，避免意外暴露校验信息。
- 异常映射的接口继承距离改为按直接接口计算：此前 `class_implements()` 把所有祖先接口放在同一距离，导致更具体的子接口映射输给父接口；现在子接口优先命中。
- `DataNormalizer` 对普通对象的公开属性递归归一化：此前对象内的枚举实例绕过 `enum_output` 策略，始终按 backing value 输出；现在与数组中的枚举输出一致。
- 响应对象改由 `ResponseFactory` 直接构造，`Cookie` 延迟解析并复用，不再每次通过容器反射 `invokeClass()` 创建；`Error` 场景下 `Cookie` 尚未注入配置时也不会在注册阶段失败。

### Performance

- 业务码前缀 → HTTP 状态码、HTTP 状态码 → 响应状态的映射改为进程内缓存：对应关系是纯函数，解析一次后复用，`Code::parse()` 不再每次回访上游枚举索引。实测 20 万次解析耗时由 0.25s 降至 0.10s（约 2.4 倍）；`isValid()`、`httpStatus()`、`status()` 复用同一份缓存。非法前缀不写入缓存，缓存条目数有界，不会被异常输入撑大。
- `EnumLookup::case()` 的枚举类探测结果改为进程内缓存：是否为可用枚举、是否提供 `tryFromValue` 只探测一次，之后复用绑定好的调用器，不再逐次回访类反射。实测该函数本身耗时基本持平（PHP 的类探测本就是廉价哈希查找），收益在于消除重复反射调用并与包内其它缓存策略保持一致。
- `EnumLabelerAdapter` 对成功解析的文案做实例内缓存（null 不缓存，避免语言包运行期补齐后被永久判为无文案），消除同一 case 在消息解析与数据格式化链路中的重复翻译；`EnumLookup::fallback()` 的 case 名标题化结果也纳入缓存，并随 `flush()` 一并失效。
- `PaginationFormatter` 在 `format()` 入口一次性解析当前页、末页与 `hasMore()` 并向下复用：此前这些指标在元数据、`hasMore()` 降级与链接生成中被重复查询，实测单次格式化对分页器的每项方法调用由多次降为 1 次。
- `ExceptionMapper::matchException()` 改用单次遍历取最优匹配替代 `usort` 排序，映射数较多时由 O(n log n) 降为 O(n)，排序语义（继承距离 → 类优先于接口 → 注册顺序）保持不变。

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

- 新增公开枚举 `Initearth\ThinkResponse\enums\ResponseCode`：19 个 6 位基础业务码（2xx 成功 / 4xx 客户端错误 / 5xx 服务端错误）与内置中文文案，无需建枚举文件即可直接使用。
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

- `MessageResolver::resolve()` 单遍收集枚举 case 并复用，同一次解析不再重复扫描枚举列表。
- `ExceptionMapper` 在构造时预计算映射类的接口标记，避免每次匹配调用 `interface_exists()`。

## [6.0.0] - 2026-12-03

### Changed

- **破坏性**：最低运行环境提升至 PHP `^8.4`、ThinkPHP `^8.1`。
- **破坏性**：测试套件迁移到 Pest（`composer test` 改为 `pest`），新增 `tests/Pest/` 目录与 `tests/Pest.php` 引导文件。
- **破坏性**：`Formatter` 默认实现拆分为 `DataNormalizer`、`MessageResolver`、`PaginationFormatter` 与 `ResponseFactory` 四个协作单元，异常处理与响应构造下沉到 `ResponseFactory`。
- **破坏性**：值对象层重写：`Code`、`ExceptionConfig`、`ExceptionContext`、`ExceptionMapping` 与 `ResponseConfig` 收敛为最终形态，配置解析与运行时状态分离。
- 服务注册改由 `extra.think.services` 声明，需执行 `php think service:discover` 生成 `vendor/services.php`；默认配置由 `extra.think.config` 映射发布为 `config/response.php`。
- 示例控制器由 Facade 调用改为构造函数注入 `Response` 服务。
- CI 工作流统一为 `.github/workflows/ci.yml`，并新增 `composer analyse`、`cs-check`、`cs-fix` 脚本与 PHPStan 配置调整。
- 新增 `.gitattributes`，过滤发布包中的开发工具与本地配置文件。
- README 重写为「安装不等于启用」的规范说明，移除历史叙述。

### Added

- 新增 `php think response:config` 命令，打印解析后的配置摘要。

## [5.0.0] - 2026-12-03

### Changed

- **破坏性**：依赖升级到 `initearth/think-enum ^4.0`，枚举描述读取迁移到上游 v4 的描述解析器。
- **破坏性**：`DescribedEnum` 桥接方式随上游描述解析器调整，`Service` 负责绑定描述解析器实例。
- `MessageResolver`、`DataNormalizer` 与 `Status` 适配新的描述语义与来源判定。

## [4.0.0] - 2026-12-03

### Changed

- **破坏性**：响应 schema 锁定，分页列表固定输出 `data.data`、分页元信息固定输出 `data.meta.pagination`，不再提供字段重命名能力。
- **破坏性**：配置键 `error_code` 更名为 `http_status`，并以 `HttpStatusPolicy` 枚举表达 `strict` / `always_200` / `always_500`；旧键名与字符串数字策略被移除，配置会直接报错。
- **破坏性**：枚举必须显式配置，移除全局静态注册入口。
- **破坏性**：`Formatter` 契约精简为 `success()` 与 `fail()`，数组输出能力拆分到独立的 `ArrayFormatter` 契约。
- 异常响应配置统一：新增 `ExceptionConfig` 与 `ExceptionMapping` 值对象，`Handle` 与配置解析的职责边界收敛。
- 移除字段映射、配置取值与枚举注册三块中间层实现，改为由值对象与注册表承担。
- 依赖升级到 `initearth/think-enum ^3.2`。

## [3.0.0] - 2026-12-02

### Changed

- 依赖 `initearth/think-enum ^3.1`，命名空间统一为 `Initearth\ThinkEnum\`
- 语言包键统一由 `EnumTranslationKey` 构造，删除本包重复实现
- 枚举描述读取统一经过 `TranslationProviderRegistry`，支持作用域 provider 与缓存失效
- `DescribedEnum` 与 `EnhancedEnum` 的描述能力桥接；保留 `?string` 回退语义
- `data` / `error` 中枚举输出改为可配置策略，默认仍输出 backing value

### Fixed

- 消息缓存键加入翻译来源 `cacheKey()`，避免切换语言集后返回旧文案
- `Status::message()` 使用配置的 `locale`
- 枚举查找恢复严格类型匹配
- README 与环境表同步到 v3 依赖范围

## [2.0.0] - 2026-12-02

### 破坏性变更

- 移除 phpDocumentor 文档生成链路：`docs/`、`.phpdoc/`、`phpdoc.dist.xml` 及 `composer.json` 中的文档依赖、脚本和 advisory 配置。
- 精简公开 API：移除 `created()`、`accepted()`、`ok()`、`localize()`、`noContent()`、`errorBadRequest()`、`errorUnauthorized()`、`errorForbidden()`、`errorNotFound()`、`errorMethodNotAllowed()`、`errorInternal()` 等快捷方法，统一使用 `success()` / `fail()` 加参数表达。
- 移除 HTML 跳转子系统及 `src/tpl/dispatch_jump.html`；需要跳转时通过 `success()` 的 `Location` 响应头实现。
- 移除旧配置键：`jump`、`paginate_key`、`enumMessage`、`fromCase`。
- 分页列表键改为 `fields.data.data` / `fields.data.meta`，不再使用独立的 `paginate_key`。
- `Formatter` 契约调整为 `success()`、`fail()`、`format()`、`paginate()`，默认实现拆分为消息解析、数据归一化、分页格式化、字段映射与响应工厂。
- 异常处理器统一为 `Initearth\ThinkResponse\Exception\Handle`，支持 `ResponsiveException`、`exception.map_merge` 与 `exception.debug_detail`。
- 最低要求提升至 PHP `>=8.4`、ThinkPHP `^8.1`、`initearth/think-enum ^1.0`。
- 包名与命名空间由 `youvision` / `Youvision` 迁移为 `initearth` / `Initearth`，GitHub 地址同步迁移到 `initearth` 组织。
- 依赖切换到 Packagist 上的 `initearth/think-enum ^2.0.0`，移除本地 path 仓库配置。

### 新增

- `examples/`：可复制进 ThinkPHP 8 应用的调试示例，覆盖成功、失败、分页、枚举消息、异常与严格码。
- `CHANGELOG.md` 与 `UPGRADE.md`。
- 配置归一化：`error_code` 支持数字字符串（如 `.env` 中的 `200` / `500`），`strict_code` 与字段 `show` 支持常见布尔字符串。
- 严格码异常文案改为按 `1xx/2xx/3xx` 与 `4xx/5xx` 描述，与实际状态码分类一致。
- 引入 `ResponsiveException` 契约与多枚举消息源，JWT 错误码可直接参与响应消息解析。
- 引入 `DescribedEnum`、`CodePolicy`、`HttpStatusPolicy` 枚举与 `JsonResponse`、`Value\Code`、`Value\ResponseConfig` 值对象。
- 引入 PHPStan、PHP-CS-Fixer 配置与 GitHub Actions 工作流。

### 修复

- 修正 README 中 `success()` / `fail()` 的返回值类型为 `JsonResponse`。
- CI 的 PHP lint 步骤覆盖 `examples/`。
- 修复字段别名、内容协商与跳转 URL 安全相关问题。

## [1.2] - 2026-11-18

> 1.1.0 未发布（无 tag、无发行记录），版本号由 v1.0.0 直接递增至 v1.2。

### Added

- 集成 `youvision/think-enum ^1.0`，枚举描述改由枚举包提供。
- 补齐测试骨架：新增 `phpunit.xml.dist`、`tests/bootstrap.php`、`tests/ResponseTest.php`、`tests/StatusTest.php`、`tests/Support/FormatterTest.php` 与 `tests/Stubs/Lang.php`。
- 新增 `composer test` 脚本。

### Changed

- 最低 PHP 版本由 `>=8.0` 提升到 `>=8.1`。
- 统一 `authors` 元信息，README 顶部加入 ThinkPHP-PanGu 索引。

## [1.0.0] - 2026-11-07

### Added

- 初始发布：面向 ThinkPHP 8 的统一响应与异常处理包（包名 `youvision/think-response`，PHP `>=8.0`，ThinkPHP `^8.0`）。
- `Response` 响应入口、`Contracts\Formatter` 契约与默认 `Support\Formatter` 实现。
- `Support\Status` 状态码与消息表、`Exception\Handle` 异常处理器、`Facade\Response` 门面与 `Service` 服务注册。
- `config/response.php` 默认配置与 `helper.php` 辅助函数。
- README 使用说明与 Apache-2.0 许可证。

[Unreleased]: https://github.com/initearth/think-response/compare/v9.0.0...HEAD
[9.0.0]: https://github.com/initearth/think-response/releases/tag/v9.0.0
[8.0.1]: https://github.com/initearth/think-response/releases/tag/v8.0.1
[8.0.0]: https://github.com/initearth/think-response/releases/tag/v8.0.0
[7.1.0]: https://github.com/initearth/think-response/releases/tag/v7.1.0
[7.0.1]: https://github.com/initearth/think-response/releases/tag/v7.0.1
[7.0.0]: https://github.com/initearth/think-response/releases/tag/v7.0.0
[6.0.0]: https://github.com/initearth/think-response/releases/tag/v6.0.0
[5.0.0]: https://github.com/initearth/think-response/releases/tag/v5.0.0
[4.0.0]: https://github.com/initearth/think-response/releases/tag/v4.0.0
[3.0.0]: https://github.com/initearth/think-response/releases/tag/v3.0.0
[2.0.0]: https://github.com/initearth/think-response/releases/tag/v2.0.0
[1.2]: https://github.com/initearth/think-response/releases/tag/v1.2
[1.0.0]: https://github.com/initearth/think-response/releases/tag/v1.0.0
