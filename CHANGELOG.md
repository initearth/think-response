# Changelog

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
