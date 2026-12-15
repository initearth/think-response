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
        $root = $this->tempRoot('response-factory-vars', 'templates');
        $template = $root . '/templates/notice.html';
        $this->writeTempFile($template, '<h1>{$message|default="维护中"}</h1>');

        try {
            $factory = new ResponseFactory(new App($root), ResponseConfig::fromArray());

            $first  = $factory->createHtml($template, ['message' => '内容一'], 200, [], []);
            $second = $factory->createHtml($template, [], 200, [], []);

            self::assertStringContainsString('内容一', $first->getContent());
            self::assertStringNotContainsString('内容一', $second->getContent());
            self::assertStringContainsString('维护中', $second->getContent());
        } finally {
            $this->removeTempRoot($root);
        }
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
