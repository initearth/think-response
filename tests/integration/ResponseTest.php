<?php

declare(strict_types=1);

namespace tests\integration;

use Initearth\ThinkResponse\Response;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\ResponseConfig;
use tests\TestCase;
use think\App;
use think\Request;
use think\response\View as ViewResponse;

final class ResponseTest extends TestCase
{
    public function testSuccessBuildsEnvelope(): void
    {
        $response = api_response()->success(['id' => 1], 'ok', 201);

        self::assertSame(201, $response->getCode());

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame('success', $payload['status']);
        self::assertSame(201, $payload['code']);
        self::assertSame('ok', $payload['message']);
        self::assertSame(['id' => 1], $payload['data']);
    }

    public function testErrorBuildsEnvelope(): void
    {
        $response = api_response()->error(['field' => ['required']], 'error', 422);

        self::assertSame(422, $response->getCode());

        /** @var array<string, mixed> $payload */
        $payload = json_decode($response->getContent(), true);

        self::assertSame('error', $payload['status']);
        self::assertSame(['field' => ['required']], $payload['error']);
        self::assertSame([], $payload['data']);
    }

    public function testJsonReturnsRawPayloadWithoutEnvelope(): void
    {
        $payload = ['ticket' => 'wx123', 'nested' => ['ok' => true]];
        $response = api_response()->json($payload, 201, ['X-Source' => 'raw']);

        self::assertSame(201, $response->getCode());
        self::assertSame('raw', $response->getHeader('X-Source'));
        self::assertSame($payload, json_decode($response->getContent(), true));
    }

    public function testJsonEncodesScalarPayload(): void
    {
        $response = api_response()->json('pong');

        self::assertSame('"pong"', $response->getContent());
    }

    public function testJsonUsesHttpStatusFromBusinessCode(): void
    {
        $response = api_response()->json(['missing' => true], 404001);

        self::assertSame(404, $response->getCode());
    }

    public function testJumpSuccessRendersRedirectPage(): void
    {
        $response = api_response()->jumpSuccess('保存成功', '/users/1', 5);

        self::assertInstanceOf(ViewResponse::class, $response);
        self::assertSame(200, $response->getCode());

        $content = $response->getContent();
        self::assertStringContainsString('保存成功', $content);
        self::assertStringContainsString('5 秒后自动跳转', $content);
        self::assertStringContainsString('window.location.href = config.url', $content);
        self::assertStringContainsString('"url":"/users/1"', $content);
        self::assertStringContainsString('"back":false', $content);
    }

    public function testJumpErrorWithoutUrlGoesBack(): void
    {
        $content = api_response()->jumpError('操作失败')->getContent();

        self::assertStringContainsString('操作失败', $content);
        self::assertStringContainsString('3 秒后返回上一页', $content);
        self::assertStringContainsString('window.history.back()', $content);
        self::assertStringContainsString('"back":true', $content);
    }

    public function testJumpRejectsDangerousUrl(): void
    {
        $content = api_response()->jumpSuccess('提示', "javascript:alert('x')")->getContent();

        self::assertStringNotContainsString('javascript:', $content);
        self::assertStringContainsString('"url":""', $content);
    }

    public function testJumpSuccessFallsBackToSameOriginReferer(): void
    {
        $app = new App(sys_get_temp_dir());
        $app->instance('request', (new Request())
            ->withHeader(['Referer' => 'http://example.com/prev'])
            ->withServer(['HTTP_HOST' => 'example.com']));

        $config = ResponseConfig::fromArray();
        $response = new Response(make_formatter(), new ResponseFactory($app, $config), $config);
        $content = $response->jumpSuccess('返回')->getContent();

        self::assertStringContainsString('"url":"http://example.com/prev"', $content);
    }

    public function testBackedEnumCodeIsAccepted(): void
    {
        $response = api_response()->success(null, '', TestResponseCode::LoginSuccess);

        self::assertSame(200, $response->getCode());
    }

    public function testNoContentResponseHasEmptyBodyEvenWhenCodeChanges(): void
    {
        $response = create_json_response(['id' => 1], 200);
        self::assertSame('{"id":1}', $response->getContent());

        $response->code(204);
        self::assertSame('', $response->getContent());
        self::assertSame(204, $response->getCode());
    }

}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
