<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\support\TemplateView;
use tests\TestCase;
use think\App;

final class TemplateViewTest extends TestCase
{
    public function testHostViewConfigAppliesToRealRendering(): void
    {
        $root = $this->tempRoot('template-view', 'templates');
        $this->writeTempFile($root . '/templates/notice.tpl', '<h1>{$message}</h1>');

        try {
            $app = new App($root);
            $app->config->set(['view' => ['type' => 'php', 'view_suffix' => 'tpl']]);
            $view = new TemplateView($app, ['view_path' => $root . '/templates' . DIRECTORY_SEPARATOR]);

            self::assertSame('<h1>合并生效</h1>', trim($view->fetch('notice', ['message' => '合并生效'])));
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testPackageViewPathOverridesHostConfig(): void
    {
        $root = $this->tempRoot('template-view-override', 'host');
        $this->writeTempFile($root . '/host/notice.tpl', '<h1>宿主</h1>');
        $this->writeTempFile($root . '/package/notice.tpl', '<h1>包内</h1>');

        try {
            $app = new App($root);
            $app->config->set([
                'view' => [
                    'view_path'   => $root . '/host' . DIRECTORY_SEPARATOR,
                    'view_suffix' => 'tpl',
                ],
            ]);
            $view = new TemplateView($app, ['view_path' => $root . '/package' . DIRECTORY_SEPARATOR]);

            self::assertSame('<h1>包内</h1>', trim($view->fetch('notice')));
        } finally {
            $this->removeTempRoot($root);
        }
    }
}
