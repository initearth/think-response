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
    public function testTemplateViewInstanceIsReusedAcrossRenders(): void
    {
        $factory = new ResponseFactory(new App(sys_get_temp_dir()), ResponseConfig::fromArray());

        $first  = $factory->createHtml('', [], 200, [], []);
        $second = $factory->createHtml('', [], 200, [], []);

        $view = $this->view($factory);

        self::assertInstanceOf(TemplateView::class, $view);
        self::assertSame($view, $this->responseView($first));
        self::assertSame($view, $this->responseView($second));
    }

    public function testTemplateViewInstanceIsCreatedLazily(): void
    {
        $factory = new ResponseFactory(new App(sys_get_temp_dir()), ResponseConfig::fromArray());

        self::assertNull($this->view($factory));
    }

    public function testCustomTemplatePathIsUsed(): void
    {
        $factory = new ResponseFactory(
            new App(sys_get_temp_dir()),
            ResponseConfig::fromArray(['template_path' => '/tmp/templates'])
        );

        $factory->createHtml('', [], 200, [], []);

        $view = $this->view($factory);
        if (!$view instanceof TemplateView) {
            self::fail('Template view instance is missing.');
        }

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

    private function view(ResponseFactory $factory): ?TemplateView
    {
        $property = new ReflectionProperty(ResponseFactory::class, 'view');
        $value    = $property->getValue($factory);

        return $value instanceof TemplateView ? $value : null;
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
