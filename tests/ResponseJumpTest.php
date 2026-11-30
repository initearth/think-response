<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Contracts\JumpRenderer;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\exception\HttpResponseException;
use think\Response as ThinkResponse;

final class ResponseJumpTest extends TestCase
{
    public function testHtmlJsonSuccessUsesFormatter(): void
    {
        $formatter = $this->createMock(Formatter::class);
        $formatter->method('format')->willReturn([
            'status'  => 'success',
            'code'    => 200,
            'message' => 'ok',
            'data'    => ['id' => 1],
            'error'   => (object) [],
        ]);

        $jsonResponse = $this->createStub(ThinkResponse::class);
        $formatter->expects(self::once())
            ->method('success')
            ->with(['id' => 1], 'ok', 200, [], [])
            ->willReturn($jsonResponse);

        $renderer = $this->createStub(JumpRenderer::class);
        $renderer->method('isHtml')->willReturn(false);

        $response = new Response($formatter, $renderer);

        $exception = $this->catchJump(static fn () => $response->html([
            'message' => 'ok',
            'data'    => ['id' => 1],
            'code'    => 200,
        ]));

        self::assertSame($jsonResponse, $exception->getResponse());
    }

    public function testJsonHtmlFormatsOnlyOnce(): void
    {
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::never())->method('format');
        $formatter->expects(self::once())
            ->method('success')
            ->with(null, 'ok', 200, [], [])
            ->willReturn($this->createStub(ThinkResponse::class));

        $renderer = $this->createStub(JumpRenderer::class);
        $renderer->method('isHtml')->willReturn(false);

        $response = new Response($formatter, $renderer);

        self::assertInstanceOf(
            HttpResponseException::class,
            $this->catchJump(static fn () => $response->html(['message' => 'ok']))
        );
    }

    public function testHtmlJsonFailureUsesFormatter(): void
    {
        $errors = ['email' => ['邮箱不能为空']];

        $formatter = $this->createMock(Formatter::class);
        $formatter->method('format')->willReturn([
            'status'  => 'error',
            'code'    => 422,
            'message' => '参数错误',
            'data'    => (object) [],
            'error'   => $errors,
        ]);

        $jsonResponse = $this->createStub(ThinkResponse::class);
        $formatter->expects(self::once())
            ->method('fail')
            ->with('参数错误', 422, $errors, [], [])
            ->willReturn($jsonResponse);

        $renderer = $this->createStub(JumpRenderer::class);
        $renderer->method('isHtml')->willReturn(false);

        $response = new Response($formatter, $renderer);

        $exception = $this->catchJump(
            static fn () => $response->html([
                'message' => '参数错误',
                'code'    => 422,
                'errors'  => $errors,
            ])
        );

        self::assertSame($jsonResponse, $exception->getResponse());
    }

    public function testHtmlUsesRenderer(): void
    {
        $payload = [
            'status'  => 'success',
            'code'    => 200101,
            'message' => '登录成功',
            'data'    => ['id' => 1],
            'error'   => (object) [],
        ];

        $formatter = $this->createStub(Formatter::class);
        $formatter->method('format')->willReturn($payload);

        $viewResponse = $this->createStub(ThinkResponse::class);
        $renderer = $this->createMock(JumpRenderer::class);
        $renderer->method('isHtml')->willReturn(true);
        $renderer->expects(self::once())
            ->method('render')
            ->with($payload, '/done', false, 5, ['X-Test' => '1'])
            ->willReturn($viewResponse);

        $response = new Response($formatter, $renderer);

        $exception = $this->catchJump(
            static fn () => $response->html([
                'message' => '登录成功',
                'data'    => ['id' => 1],
                'code'    => 200101,
                'url'     => '/done',
                'back'    => false,
                'wait'    => 5,
                'headers' => ['X-Test' => '1'],
            ])
        );

        self::assertSame($viewResponse, $exception->getResponse());
    }

    public function testHtmlRendererReceivesCanonicalStatusWhenFieldIsHidden(): void
    {
        $formatter = $this->createStub(Formatter::class);
        $formatter->method('format')->willReturn([
            'code'    => 404,
            'message' => '未找到',
            'data'    => (object) [],
            'error'   => (object) [],
        ]);

        $viewResponse = $this->createStub(ThinkResponse::class);
        $renderer     = $this->createMock(JumpRenderer::class);
        $renderer->method('isHtml')->willReturn(true);
        $renderer->expects(self::once())
            ->method('render')
            ->with(
                self::callback(static fn (array $payload): bool => ($payload['status'] ?? null) === 'error'),
                null,
                null,
                3,
                []
            )
            ->willReturn($viewResponse);

        $response = new Response($formatter, $renderer);

        $exception = $this->catchJump(
            static fn () => $response->html(['message' => '未找到', 'code' => 404])
        );

        self::assertSame($viewResponse, $exception->getResponse());
    }

    public function testRedirectUsesRenderer(): void
    {
        $formatter = $this->createStub(Formatter::class);

        $redirectResponse = $this->createStub(ThinkResponse::class);
        $renderer = $this->createMock(JumpRenderer::class);
        $renderer->expects(self::once())
            ->method('redirect')
            ->with('/admin/index/index', 301, ['from' => 'home'], false)
            ->willReturn($redirectResponse);

        $response = new Response($formatter, $renderer);

        $exception = $this->catchJump(
            static fn () => $response->redirect('/admin/index/index', 301, ['from' => 'home'], false)
        );

        self::assertSame($redirectResponse, $exception->getResponse());
    }

    private function catchJump(callable $callback): HttpResponseException
    {
        try {
            $callback();
        } catch (HttpResponseException $e) {
            return $e;
        }

        self::fail('Expected HttpResponseException');
    }
}
