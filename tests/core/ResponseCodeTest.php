<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\ResponseCode;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use tests\TestCase;

final class ResponseCodeTest extends TestCase
{
    public function testEveryCodeIsAValidBusinessCode(): void
    {
        foreach (ResponseCode::cases() as $case) {
            self::assertTrue(Code::isValid($case->value), $case->name);
        }
    }

    public function testCodesAreUnique(): void
    {
        $values = array_map(static fn (ResponseCode $case): int => $case->value, ResponseCode::cases());

        self::assertSame($values, array_values(array_unique($values)));
    }

    public function testHttpPrefixDeterminesStatusFamily(): void
    {
        foreach (ResponseCode::cases() as $case) {
            self::assertSame($this->expectedStatus($case), Code::status($case->value), $case->name);
        }
    }

    public function testEachCodeAcceptsItsOwnIntent(): void
    {
        foreach (ResponseCode::cases() as $case) {
            $parsed = Code::forIntent($case, $this->intentFor($case));

            self::assertSame($case->value, $parsed->value, $case->name);
            self::assertSame($this->expectedStatus($case), $parsed->status, $case->name);
        }
    }

    public function testMismatchedIntentIsRejectedInStrictMode(): void
    {
        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx response code, got 500000.');

        Code::forIntent(ResponseCode::SERVER_ERROR, ResponseIntent::SUCCESS);
    }

    public function testEveryCaseHasBuiltInMessage(): void
    {
        $messages = ResponseCode::defaultMessages();
        $names    = array_map(static fn (ResponseCode $case): string => $case->name, ResponseCode::cases());

        self::assertSame($names, array_keys($messages));
    }

    public function testDefaultMessagesAreEmptyForOtherGroups(): void
    {
        self::assertSame([], ResponseCode::defaultMessages('custom'));
    }

    public function testBuiltInMessageResolvesThroughLabeler(): void
    {
        self::assertSame('操作成功', EnumLookup::description(ResponseCode::SUCCESS, make_labels(), 'enums'));
        self::assertSame('登录凭证已过期', EnumLookup::description(ResponseCode::TOKEN_EXPIRED, make_labels(), 'enums'));
    }

    public function testRegisteredEnumProvidesResponseMessage(): void
    {
        $result = make_formatter(['enum' => [ResponseCode::class]])->format(Code::parse(ResponseCode::SUCCESS), '');

        self::assertSame('success', $result['status']);
        self::assertSame(200000, $result['code']);
        self::assertSame('操作成功', $result['message']);
    }

    public function testUnregisteredEnumFallsBackToDefaultMessage(): void
    {
        $result = make_formatter()->format(Code::parse(ResponseCode::SUCCESS), '');

        self::assertSame(200000, $result['code']);
        self::assertSame('操作成功', $result['message']);
    }

    public function testBuiltInCodesFlowThroughResponseEntryPoints(): void
    {
        $response = api_response(['enum' => [ResponseCode::class]]);

        $success = $response->success(null, '', ResponseCode::SUCCESS);
        $error   = $response->error(null, '', ResponseCode::TOKEN_EXPIRED);
        $fail    = $response->fail(null, '', ResponseCode::SERVER_ERROR);

        self::assertSame(200, $success->getCode());
        self::assertSame(401, $error->getCode());
        self::assertSame(500, $fail->getCode());

        /** @var array<string, mixed> $payload */
        $payload = json_decode($success->getContent(), true);

        self::assertSame('success', $payload['status']);
        self::assertSame(200000, $payload['code']);
        self::assertSame('操作成功', $payload['message']);
    }

    private function intentFor(ResponseCode $case): ResponseIntent
    {
        $httpStatus = Code::httpStatus($case->value);

        return match (true) {
            $httpStatus >= 400 && $httpStatus < 500 => ResponseIntent::ERROR,
            $httpStatus >= 500 => ResponseIntent::FAIL,
            default => ResponseIntent::SUCCESS,
        };
    }

    private function expectedStatus(ResponseCode $case): ResponseStatus
    {
        $httpStatus = Code::httpStatus($case->value);

        return match (true) {
            $httpStatus >= 400 && $httpStatus < 500 => ResponseStatus::ERROR,
            $httpStatus >= 500 => ResponseStatus::FAIL,
            default => ResponseStatus::SUCCESS,
        };
    }
}
