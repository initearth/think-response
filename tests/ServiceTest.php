<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Service;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\Handle as ThinkHandle;

final class ServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
    }

    public function testDefaultExceptionHandlerIsReplaced(): void
    {
        $app = new App(sys_get_temp_dir());

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testCustomExceptionHandlerIsPreserved(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(CustomHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerCanBeDisabled(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['response' => ['exception' => ['enable' => false]]]);

        (new Service($app))->register();

        self::assertSame(ThinkHandle::class, $app->getAlias(ThinkHandle::class));
    }
}

class CustomHandle extends ThinkHandle
{
}
