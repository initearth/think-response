<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\support\TemplateView;
use ReflectionMethod;
use tests\TestCase;
use think\App;

final class TemplateViewTest extends TestCase
{
    public function testHostViewConfigIsPreserved(): void
    {
        $view   = new TemplateView(
            $this->app(['view_dir_name' => 'templates', 'view_suffix' => 'tpl']),
            ['view_path' => '/pkg/']
        );
        $config = $this->resolve($view);

        self::assertSame('templates', $config['view_dir_name']);
        self::assertSame('tpl', $config['view_suffix']);
    }

    public function testPackageViewPathOverridesHostConfig(): void
    {
        $view   = new TemplateView($this->app(['view_path' => '/host/']), ['view_path' => '/pkg/']);
        $config = $this->resolve($view);

        self::assertSame('/pkg/', $config['view_path']);
    }

    public function testDriverTypeIsRemoved(): void
    {
        $view   = new TemplateView($this->app(['type' => 'php']), ['view_path' => '/pkg/']);
        $config = $this->resolve($view);

        self::assertArrayNotHasKey('type', $config);
    }

    public function testFallsBackToPackageConfigWithoutHostViewConfig(): void
    {
        $view   = new TemplateView($this->app(null), ['view_path' => '/pkg/']);
        $config = $this->resolve($view);

        self::assertSame(['view_path' => '/pkg/'], $config);
    }

    /**
     * @param array<string, mixed>|null $viewConfig
     */
    private function app(?array $viewConfig): App
    {
        $app = new App(sys_get_temp_dir());
        if ($viewConfig !== null) {
            $app->config->set(['view' => $viewConfig]);
        }

        return $app;
    }

    /**
     * 框架在创建驱动时以驱动类型调用 resolveConfig()，配置分组固定为 view。
     *
     * @return array<string, mixed>
     */
    private function resolve(TemplateView $view): array
    {
        $method = new ReflectionMethod(TemplateView::class, 'resolveConfig');
        $result = $method->invoke($view, 'think');

        self::assertIsArray($result);

        return $result;
    }
}
