<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests;

use Initearth\ThinkResponse\Contracts\Formatter;
use Initearth\ThinkResponse\Http\JsonResponse;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testSuccessDelegatesToFormatter(): void
    {
        $expected  = JsonResponse::make(['id' => 1]);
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

    public function testFailDelegatesToFormatter(): void
    {
        $expected  = JsonResponse::make(['error' => true]);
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
            ->willReturn(JsonResponse::make([]));

        (new Response($formatter))->success(null, '', TestResponseCode::LoginSuccess);
    }
}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
