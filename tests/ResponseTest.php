<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;
use think\Response as ThinkResponse;

final class ResponseTest extends TestCase
{
    public function testSuccessDelegatesToFormatter(): void
    {
        $expected = $this->createStub(ThinkResponse::class);
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('success')
            ->with(['id' => 1], 'ok', 201, ['X-Test' => '1'], ['json_encode_param' => JSON_UNESCAPED_UNICODE])
            ->willReturn($expected);

        $response = new Response($formatter);
        self::assertSame($expected, $response->success(
            ['id' => 1],
            'ok',
            201,
            ['X-Test' => '1'],
            ['json_encode_param' => JSON_UNESCAPED_UNICODE]
        ));
    }

    public function testJsonReturnsRawJson(): void
    {
        $response = (new Response($this->createStub(Formatter::class)))->json(
            ['id' => 1],
            201,
            ['X-Test' => '1']
        );

        self::assertSame(201, $response->getCode());
        self::assertSame('{"id":1}', $response->getContent());
    }

    public function testFailDelegatesToFormatter(): void
    {
        $expected = $this->createStub(ThinkResponse::class);
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('fail')
            ->with('error', 422, ['field' => 'required'], [], [])
            ->willReturn($expected);

        $response = new Response($formatter);
        self::assertSame($expected, $response->fail('error', 422, ['field' => 'required']));
    }

    public function testBackedEnumCodeIsDelegated(): void
    {
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('success')
            ->with(null, '', TestResponseCode::LoginSuccess, [], [])
            ->willReturn($this->createStub(ThinkResponse::class));

        (new Response($formatter))->success(null, '', TestResponseCode::LoginSuccess);
    }
}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
