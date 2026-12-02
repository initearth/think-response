<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;
use Initearth\ThinkResponse\Contracts\Formatter as FormatterContract;
use Initearth\ThinkResponse\Exception\Handle;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\Support\EnumRegistry;
use PHPUnit\Framework\TestCase;
use think\App;
use think\Container;
use think\exception\Handle as ThinkHandle;
use think\facade\Lang;

final class ServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        EnumRegistry::clear();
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

    public function testExceptionHandlerCanBeForcedToOverrideCustomHandler(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->bind(ThinkHandle::class, CustomHandle::class);
        $app->config->set(['response' => ['exception' => ['override' => true]]]);

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerResolvesWithInjectedResponseConfig(): void
    {
        $app = new App(sys_get_temp_dir());

        (new Service($app))->register();

        self::assertInstanceOf(Handle::class, $app->make(ThinkHandle::class));
    }

    public function testRegisteredEnumsAreMergedIntoFormatterConfig(): void
    {
        $key = 'enums.' . RegisteredResponseCode::class . '.i:200101';
        Lang::$messages[$key] = '注册枚举消息';
        EnumRegistry::register(RegisteredResponseCode::class);

        try {
            $app = new App(sys_get_temp_dir());
            $app->config->set(['response' => ['enum' => []]]);
            (new Service($app))->register();

            $formatter = $app->make(FormatterContract::class);
            self::assertInstanceOf(FormatterContract::class, $formatter);
            self::assertSame('注册枚举消息', $formatter->format(null, '', 200101)['message']);
        } finally {
            unset(Lang::$messages[$key]);
        }
    }
}

class CustomHandle extends ThinkHandle
{
}

enum RegisteredResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case Registered = 200101;
}
