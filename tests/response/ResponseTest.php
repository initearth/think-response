<?php

declare(strict_types=1);

namespace tests\response;

use PHPUnit\Framework\TestCase;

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

    public function testBackedEnumCodeIsAccepted(): void
    {
        $response = api_response()->success(null, '', TestResponseCode::LoginSuccess);

        self::assertSame(200, $response->getCode());
    }
}

enum TestResponseCode: int
{
    case LoginSuccess = 200101;
}
