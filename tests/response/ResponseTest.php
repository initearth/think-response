<?php

declare(strict_types=1);

namespace tests\response;

use Initearth\ThinkResponse\contract\Formatter;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response;
use PHPUnit\Framework\TestCase;

final class ResponseTest extends TestCase
{
    public function testSuccessDelegatesToFormatter(): void
    {
        $expected  = jsonResponse(['id' => 1]);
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

    public function testErrorDelegatesToFormatter(): void
    {
        $expected  = jsonResponse(['error' => true]);
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('error')
            ->with('error', 422, ['field' => 'required'], [], [])
            ->willReturn($expected);

        $response = new Response($formatter);
        self::assertSame($expected, $response->error('error', 422, ['field' => 'required']));
    }

    public function testFailDelegatesToFormatter(): void
    {
        $expected  = jsonResponse(['error' => true]);
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('fail')
            ->with('failed', 500, ['field' => 'required'], [], [])
            ->willReturn($expected);

        $response = new Response($formatter);
        self::assertSame($expected, $response->fail('failed', 500, ['field' => 'required']));
    }

    public function testBackedEnumCodeIsDelegated(): void
    {
        $formatter = $this->createMock(Formatter::class);
        $formatter->expects(self::once())
            ->method('success')
            ->with(null, '', TestResponseCode::LoginSuccess, [], [])
            ->willReturn(jsonResponse([]));

        (new Response($formatter))->success(null, '', TestResponseCode::LoginSuccess);
    }
}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
