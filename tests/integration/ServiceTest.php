<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkEnums\i18n\EnumI18n;
use Initearth\ThinkResponse\contract\ArrayFormatter as ArrayFormatterContract;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\contract\Formatter as FormatterContract;
use Initearth\ThinkResponse\exception\Handle;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\Service;
use Initearth\ThinkResponse\support\Formatter;
use Initearth\ThinkResponse\support\NullEnumLabeler;
use RuntimeException;
use stdClass;
use tests\TestCase;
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

    private function app(bool $exceptionEnabled = false, string $handler = 'auto'): App
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set([
            'think_response' => ['exception' => ['enable' => $exceptionEnabled, 'handler' => $handler]],
        ]);
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');
        $app->instance('lang', $lang);
        $app->instance(EnumI18n::class, new EnumI18n($lang, dirname(__DIR__) . '/lang'));

        return $app;
    }

    /**
     * 构造一个没有注册 EnumI18n 的应用：模拟宿主未启用 think-enums 服务的场景。
     */
    private function appWithoutEnumI18n(): App
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['think_response' => []]);
        $lang = new Lang($app);
        $lang->setLangSet('zh-cn');
        $app->instance('lang', $lang);

        return $app;
    }

    public function testDefaultDoesNotReplaceExceptionHandler(): void
    {
        $app = $this->app();

        (new Service($app))->register();

        self::assertSame(ThinkHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testCustomExceptionHandlerIsKeptUnderAutoPolicy(): void
    {
        $app = $this->app(true);
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(CustomHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerIsNotTouchedWhenDisabled(): void
    {
        $app = $this->app();
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(CustomHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testReplacePolicyOverridesCustomHandler(): void
    {
        $app = $this->app(true, 'replace');
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(Handle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testSkipPolicyKeepsCustomHandler(): void
    {
        $app = $this->app(true, 'skip');
        $app->bind(ThinkHandle::class, CustomHandle::class);

        (new Service($app))->register();

        self::assertSame(CustomHandle::class, $app->getAlias(ThinkHandle::class));
    }

    public function testExceptionHandlerResolvesWithInjectedResponseConfig(): void
    {
        $app = $this->app(true);

        (new Service($app))->register();

        self::assertInstanceOf(Handle::class, $app->make(ThinkHandle::class));
    }

    public function testFormatterAndArrayFormatterAreBound(): void
    {
        $app = $this->app();

        (new Service($app))->register();

        $make_formatter = $app->make(FormatterContract::class);
        $arrayFormatter = $app->make(ArrayFormatterContract::class);

        self::assertInstanceOf(Formatter::class, $make_formatter);
        self::assertSame($make_formatter, $arrayFormatter);
        self::assertInstanceOf(EnumLabeler::class, $app->make(EnumLabeler::class));
    }

    public function testEnumLabelerDegradesWhenEnumI18nIsUnavailable(): void
    {
        $app = $this->appWithoutEnumI18n();

        (new Service($app))->register();

        self::assertInstanceOf(NullEnumLabeler::class, $app->make(EnumLabeler::class));
    }

    public function testEnumLabelerDegradesWhenEnumI18nBindingIsInvalid(): void
    {
        $app = $this->appWithoutEnumI18n();
        $app->bind(EnumI18n::class, stdClass::class);

        (new Service($app))->register();

        self::assertInstanceOf(NullEnumLabeler::class, $app->make(EnumLabeler::class));
    }

    public function testResponseRendersWithFallbackMessageWhenEnumI18nIsUnavailable(): void
    {
        $app = $this->appWithoutEnumI18n();

        (new Service($app))->register();

        $response = $app->make(Response::class);
        if (!$response instanceof Response) {
            throw new RuntimeException('Response service binding is missing.');
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->error(null, '', 400)->getContent(), true);

        self::assertSame('error', $payload['status']);
        self::assertSame(400, $payload['code']);
        self::assertSame('请求参数错误', $payload['message']);
    }

    public function testResponseServiceIsResolvedWithoutExplicitBinding(): void
    {
        $app = $this->appWithoutEnumI18n();

        (new Service($app))->register();

        self::assertSame(Response::class, $app->getAlias(Response::class));
        self::assertInstanceOf(Response::class, $app->make(Response::class));
    }

    public function testNonArrayConfigIsRejectedAtStartup(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['think_response' => 'invalid']);

        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('Config [think_response] must be an array.');

        (new Service($app))->register();
    }

    public function testNonStringConfigKeyIsRejectedAtStartup(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->config->set(['think_response' => [0 => 'invalid']]);

        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('Config [think_response] must only contain string keys, got int key.');

        (new Service($app))->register();
    }
}

class CustomHandle extends ThinkHandle
{
}
