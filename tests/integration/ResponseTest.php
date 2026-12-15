<?php

declare(strict_types=1);

namespace tests\integration;

use tests\TestCase;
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

    public function testHtmlRendersTemplateFromConfiguredPath(): void
    {
        $directory = $this->tempRoot('response', 'templates');
        $template  = $directory . '/templates/maintenance.html';
        $this->writeTempFile($template, '<h1>{$message}</h1>');

        try {
            $response = api_response(['template_path' => $directory . '/templates'])->html(
                'maintenance',
                ['message' => '维护中'],
                503,
                ['X-Page' => '1']
            );

            self::assertInstanceOf(ViewResponse::class, $response);
            self::assertSame(503, $response->getCode());
            self::assertSame('<h1>维护中</h1>', trim($response->getContent()));
            self::assertSame('text/html; charset=utf-8', $response->getHeader('Content-Type'));
            self::assertSame('1', $response->getHeader('X-Page'));
        } finally {
            $this->removeTempRoot($directory);
        }
    }

    public function testHtmlUsesBuiltInDefaultTemplate(): void
    {
        $response = api_response()->html('', ['title' => '通知', 'message' => '升级中']);

        self::assertSame(200, $response->getCode());
        self::assertStringContainsString('<title>通知</title>', $response->getContent());
        self::assertStringContainsString('<h1>升级中</h1>', $response->getContent());
    }

    public function testHtmlAcceptsBackedEnumCode(): void
    {
        $response = api_response()->html('', [], TestResponseCode::LoginSuccess);

        self::assertSame(200, $response->getCode());
        self::assertStringContainsString('维护中', $response->getContent());
    }
}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
