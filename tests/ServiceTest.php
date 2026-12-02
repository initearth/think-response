<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkResponse\Contracts\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\Support\Formatter;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\Handle as ThinkHandle;

final class ServiceTest extends TestCase
{
    protected function setUp(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
        Container::getInstance()->instance(TranslationProvider::class, translations());
        Container::getInstance()->instance(EnumDescriptionResolver::class, descriptions());
    }

    protected function tearDown(): void
    {
        Container::setInstance(new Container());
        Container::getInstance()->instance('lang', new \stdClass());
    }

    private function app(): App
    {
        $app = new App(sys_get_temp_dir());
        $app->instance(TranslationProvider::class, translations());
        $app->instance(EnumDescriptionResolver::class, descriptions());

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
        $app->config->set(['response' => ['exception' => ['enable' => false]]]);

        (new Service($app))->register();

        self::assertSame(ThinkHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerCanBeForcedToOverrideCustomHandler(): void
    {
        $app = $this->app();
        $app->bind(ThinkHandle::class, CustomHandle::class);
        $app->config->set(['response' => ['exception' => ['override' => true]]]);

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
        $app->instance(TranslationProvider::class, translations());
        $app->instance(EnumDescriptionResolver::class, descriptions());

        (new Service($app))->register();

        $formatter = $app->make(FormatterContract::class);
        $arrayFormatter = $app->make(ArrayFormatterContract::class);

        self::assertInstanceOf(Formatter::class, $formatter);
        self::assertSame($formatter, $arrayFormatter);
    }
}

class CustomHandle extends ThinkHandle
{
}
