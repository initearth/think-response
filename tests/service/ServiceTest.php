<?php

declare(strict_types=1);

namespace tests\service;

use Initearth\ThinkEnums\EnumI18n;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\support\Formatter;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\Handle as ThinkHandle;
use think\Lang;

final class ServiceTest extends TestCase
{
    protected function setUp(): void
    {
        Container::setInstance(new Container());
        $lang = new Lang(new App(sys_get_temp_dir()));
        $lang->setLangSet('zh-cn');
        Container::getInstance()->instance('lang', $lang);
        Container::getInstance()->instance(EnumI18n::class, new EnumI18n($lang, dirname(__DIR__) . '/lang'));
    }

    protected function tearDown(): void
    {
        Container::setInstance(new Container());
    }

    private function app(): App
    {
        $app = new App(sys_get_temp_dir());
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');
        $app->instance('lang', $lang);
        $app->instance(EnumI18n::class, new EnumI18n($lang, dirname(__DIR__) . '/lang'));

        return $app;
    }

    public function testDefaultExceptionHandlerIsReplaced(): void
    {
        $app = $this->app();

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testCustomExceptionHandlerIsPreserved(): void
    {
        $app = $this->app();
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(CustomHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerCanBeDisabled(): void
    {
        $app = $this->app();
        $app->config->set(['think_response' => ['exception' => ['enable' => false]]]);

        (new Service($app))->register();

        self::assertSame(ThinkHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerCanBeForcedToOverrideCustomHandler(): void
    {
        $app = $this->app();
        $app->bind(ThinkHandle::class, CustomHandle::class);
        $app->config->set(['think_response' => ['exception' => ['override' => true]]]);

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerResolvesWithInjectedResponseConfig(): void
    {
        $app = $this->app();

        (new Service($app))->register();

        self::assertInstanceOf(Handle::class, $app->make(ThinkHandle::class));
    }

    public function testFormatterAndArrayFormatterAreBound(): void
    {
        $app = $this->app();

        (new Service($app))->register();

        $formatter = $app->make(FormatterContract::class);
        $arrayFormatter = $app->make(ArrayFormatterContract::class);

        self::assertInstanceOf(Formatter::class, $formatter);
        self::assertSame($formatter, $arrayFormatter);
        self::assertInstanceOf(EnumLabeler::class, $app->make(EnumLabeler::class));
    }
}

class CustomHandle extends ThinkHandle
{
}
