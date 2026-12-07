<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use tests\TestCase;
use think\App;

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
    }

    public function testCustomTemplatePathIsUsed(): void
    {
        $root = $this->tempRoot('response-factory', 'templates');
        $this->writeTempFile($root . '/templates/notice.html', '<h1>{$message}</h1>');

        try {
            $factory = new ResponseFactory(
                new App($root),
                ResponseConfig::fromArray(['template_path' => $root . '/templates'])
            );
            $response = $factory->createHtml('notice', ['message' => '自定义路径'], 200, [], []);

            self::assertSame('<h1>自定义路径</h1>', trim($response->getContent()));
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testHostViewConfigAppliesToRealRendering(): void
    {
        $root = $this->tempRoot('response-factory-host', 'templates');
        $this->writeTempFile($root . '/templates/notice.tpl', '<h1>{$message}</h1>');

        try {
            $app = new App($root);
            $app->config->set(['view' => ['view_suffix' => 'tpl']]);

            $factory  = new ResponseFactory($app, ResponseConfig::fromArray(['template_path' => $root . '/templates']));
            $response = $factory->createHtml('notice', ['message' => '合并生效'], 200, [], []);

            self::assertSame('<h1>合并生效</h1>', trim($response->getContent()));
        } finally {
            $this->removeTempRoot($root);
        }
    }
}
