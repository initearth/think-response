<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use think\App;
use think\helper\Arr;
use think\View as ThinkView;

/**
 * 响应模板视图。
 *
 * 合并宿主 `config/view.php` 与本包配置：宿主配置保留（视图目录名、模板后缀、编译缓存等），
 * 本包的模板路径优先级最高，避免内置模板被宿主 view_path 遮蔽。
 */
final class TemplateView extends ThinkView
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(App $app, private readonly array $config)
    {
        parent::__construct($app);
    }

    #[\Override]
    public function getDefaultDriver(): string
    {
        return 'think';
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    protected function resolveConfig(string $name): array
    {
        // 视图配置固定来自宿主 config/view.php：$name 是驱动类型而非配置分组名，
        // 与框架 think\View::resolveConfig() 的取值方式保持一致。
        $values = $this->app->config->get('view', []);
        $values = is_array($values) ? $values : [];

        // 与框架保持一致：视图驱动类型由 getDefaultDriver() 决定，不从配置读取。
        Arr::forget($values, 'type');

        return array_replace($values, $this->config);
    }
}
