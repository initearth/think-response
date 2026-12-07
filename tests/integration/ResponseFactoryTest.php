<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\support\TemplateView;
use Initearth\ThinkResponse\value\ResponseConfig;
use ReflectionMethod;
use ReflectionProperty;
use tests\TestCase;
use think\App;
use think\response\View as ViewResponse;

final class ResponseFactoryTest extends TestCase
{
    public function testTemplateVariablesDoNotLeakAcrossRenders(): void
    {
        $factory = new ResponseFactory(new App(sys_get_temp_dir()), ResponseConfig::fromArray());

        $first  = $factory->createHtml('', ['title' => '第一次', 'message' => '内容一'], 200, [], []);
        $second = $factory->createHtml('', [], 200, [], []);

        self::assertStringContainsString('第一次', $first->getContent());
        self::assertStringNotContainsString('第一次', $second->getContent());
        self::assertStringContainsString('维护中', $second->getContent());

        $firstView  = $this->responseView($first);
        $secondView = $this->responseView($second);
        self::assertInstanceOf(TemplateView::class, $firstView);
        self::assertInstanceOf(TemplateView::class, $secondView);
        self::assertNotSame($firstView, $secondView);
    }

    public function testCustomTemplatePathIsUsed(): void
    {
        $factory = new ResponseFactory(
            new App(sys_get_temp_dir()),
            ResponseConfig::fromArray(['template_path' => '/tmp/templates'])
        );

        $response = $factory->createHtml('', [], 200, [], []);
        $view     = $this->responseView($response);

        self::assertInstanceOf(TemplateView::class, $view);
        $config = $this->resolveConfig($view);

        self::assertSame('/tmp/templates' . DIRECTORY_SEPARATOR, $config['view_path']);
    }

    public function testHostViewConfigAppliesToRealRendering(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'think_response_' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);
        $template = $directory . DIRECTORY_SEPARATOR . 'notice.tpl';
        file_put_contents($template, '<h1>{$message}</h1>');

        try {
            $app = new App(sys_get_temp_dir());
            $app->config->set(['view' => ['view_suffix' => 'tpl']]);

            $factory  = new ResponseFactory($app, ResponseConfig::fromArray(['template_path' => $directory]));
            $response = $factory->createHtml('notice', ['message' => '合并生效'], 200, [], []);

            self::assertSame('<h1>合并生效</h1>', trim($response->getContent()));
        } finally {
            @unlink($template);
            @rmdir($directory);
        }
    }

    private function responseView(ViewResponse $response): mixed
    {
        $property = new ReflectionProperty(ViewResponse::class, 'view');

        return $property->getValue($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConfig(TemplateView $view): array
    {
        $method = new ReflectionMethod(TemplateView::class, 'resolveConfig');
        $result = $method->invoke($view, 'think');

        self::assertIsArray($result);

        return $result;
    }
}
