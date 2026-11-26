<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Support\JumpRenderer;
use Initearth\ThinkResponse\Support\JumpTemplate;
use PHPUnit\Framework\TestCase;
use think\Container;
use think\Cookie;
use think\Request;
use think\Response as ThinkResponse;
use think\View as BaseView;

final class JumpRendererTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Container::setInstance(new Container());

        Container::getInstance()->instance('request', new TestRequest());
        Container::getInstance()->instance(Cookie::class, $this->createStub(Cookie::class));
    }

    public function testSuccessUsesThinkViewAndEscapesVariables(): void
    {
        $view = $this->createMock(BaseView::class);
        $view->method('assign')->willReturnSelf();
        $view->expects(self::once())
            ->method('fetch')
            ->with(
                self::stringContains('dispatch_jump.html'),
                self::callback(function (array $vars): bool {
                    self::assertSame(['response', 'meta'], array_keys($vars));
                    self::assertSame('success', $vars['response']['status']);
                    self::assertSame(200101, $vars['response']['code']);
                    self::assertSame('&lt;b&gt;ok&lt;/b&gt;', $vars['response']['message']);
                    self::assertSame(['id' => 1], $vars['response']['data']);
                    self::assertEquals((object) [], $vars['response']['error']);
                    self::assertSame('https://example.com/?a=1&amp;b=2', $vars['meta']['jump']['url']);
                    self::assertStringContainsString('\\u0026', $vars['meta']['jump']['urlJson']);
                    self::assertSame(5, $vars['meta']['jump']['wait']);
                    self::assertFalse($vars['meta']['jump']['back']);

                    return true;
                })
            )
            ->willReturn('rendered');

        Container::getInstance()->instance(BaseView::class, $view);

        $renderer = new JumpRenderer([
            'default_url'           => '/',
            'allowed_referer_hosts' => [],
        ]);

        $response = $renderer->render(
            [
                'status'  => 'success',
                'code'    => 200101,
                'message' => '<b>ok</b>',
                'data'    => ['id' => 1],
                'error'   => (object) [],
            ],
            'https://example.com/?a=1&b=2',
            false,
            5,
            ['X-Test' => '1']
        );

        self::assertInstanceOf(ThinkResponse::class, $response);
        self::assertSame('rendered', $response->getContent());
    }

    public function testHtmlDetection(): void
    {
        $renderer = new JumpRenderer();

        self::assertTrue($renderer->isHtml());

        Container::getInstance()->instance('request', new TestRequest(json: true));

        self::assertFalse($renderer->isHtml());
    }

    public function testUrlFilter(): void
    {
        $renderer = new class () extends JumpRenderer {
            public function filter(?string $url): ?string
            {
                return $this->filterUrl($url);
            }
        };

        self::assertSame('', $renderer->filter('javascript:alert(1)'));
        self::assertSame('', $renderer->filter('data:text/html,test'));
        self::assertSame('', $renderer->filter('//evil.example'));
        self::assertSame('', $renderer->filter('/\\evil.example'));
        self::assertSame('', $renderer->filter("/done\nSet-Cookie: x=1"));
        self::assertSame('/done', $renderer->filter('/done'));
    }

    public function testMissingCustomTemplateFallsBackToDefault(): void
    {
        $renderer = new class (['success_tmpl' => '/path/does/not/exist.html']) extends JumpRenderer {
            public function template(string $key): string
            {
                return parent::template($key);
            }
        };

        self::assertSame(JumpTemplate::default(), $renderer->template('success_tmpl'));
    }
}

final class TestRequest extends Request
{
    public function __construct(private readonly bool $json = false)
    {
    }

    public function isJson(): bool
    {
        return $this->json;
    }

    public function isAjax(bool $ajax = false): bool
    {
        return false;
    }

    public function server(string $name = '', string $default = '')
    {
        return $default;
    }

    public function host(bool $strict = false): string
    {
        return 'example.com';
    }
}
