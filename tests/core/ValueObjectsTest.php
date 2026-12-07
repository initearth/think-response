<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ExceptionHandlerPolicy;
use Initearth\ThinkResponse\exception\ResponseException;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\DefaultConfig;
use Initearth\ThinkResponse\value\ExceptionConfig;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use tests\TestCase;

final class ValueObjectsTest extends TestCase
{
    public function testCodeDerivesHttpStatusFromBusinessCode(): void
    {
        self::assertSame(200, Code::parse(200101)->httpStatus);
        self::assertSame(404, Code::parse(404001)->httpStatus);
        self::assertSame(500, Code::parse(500102)->httpStatus);
    }


    public function testExceptionConfigIsOptInByDefault(): void
    {
        self::assertFalse(ExceptionConfig::fromArray([], CodePolicy::STRICT)->enable);
        self::assertFalse(ResponseConfig::fromArray()->exception->enable);
    }

    public function testExceptionConfigDefaultsToAutoHandlerPolicy(): void
    {
        self::assertSame(
            ExceptionHandlerPolicy::AUTO,
            ExceptionConfig::fromArray([], CodePolicy::STRICT)->handler
        );
        self::assertSame(
            ExceptionHandlerPolicy::AUTO,
            ResponseConfig::fromArray()->exception->handler
        );
    }

    public function testExceptionConfigAcceptsExplicitHandlerPolicy(): void
    {
        self::assertSame(
            ExceptionHandlerPolicy::REPLACE,
            ExceptionConfig::fromArray(['handler' => 'replace'], CodePolicy::STRICT)->handler
        );
        self::assertSame(
            ExceptionHandlerPolicy::SKIP,
            ResponseConfig::fromArray(['exception' => ['handler' => 'skip']])->exception->handler
        );
    }

    public function testExceptionConfigRejectsUnknownHandlerPolicy(): void
    {
        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('response.exception.handler must be auto, replace or skip.');

        ExceptionConfig::fromArray(['handler' => 'override'], CodePolicy::STRICT);
    }

    public function testResponseConfigRejectsUnknownHandlerPolicy(): void
    {
        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('response.exception.handler must be auto, replace or skip.');

        ResponseConfig::fromArray(['exception' => ['handler' => 'override']]);
    }

    public function testExceptionConfigRejectsNonStringHandlerPolicy(): void
    {
        $this->expectException(ResponseException::class);
        $this->expectExceptionMessage('response.exception.handler must be auto, replace or skip.');

        ExceptionConfig::fromArray(['handler' => 1], CodePolicy::STRICT);
    }

    public function testResponseConfigExposesMessagesAndDefaultsThroughPropertyHooks(): void
    {
        $config = ResponseConfig::fromArray([
            'messages'        => [200101 => '登录成功'],
            'default_message' => ['success' => '默认成功'],
        ]);

        self::assertSame('登录成功', $config->messages[200101]);
        self::assertSame('默认成功', $config->defaultMessages['success']);
        self::assertSame('enums', (new ResponseContext())->locale);
    }

    public function testDefaultConfigIsResolvedOnceAndCached(): void
    {
        $first  = DefaultConfig::all();
        $second = DefaultConfig::all();

        self::assertSame($first, $second);
        self::assertIsArray($first['exception']);
    }

    public function testDefaultConfigSnapshotIsNotAffectedByCallerChanges(): void
    {
        $snapshot = DefaultConfig::all();
        $snapshot['code_policy'] = 'coerce';

        self::assertSame('strict', DefaultConfig::all()['code_policy']);
    }

    public function testResponseConfigReadsFromCachedDefaults(): void
    {
        $config = ResponseConfig::fromArray();

        self::assertSame('enums', ResponseContext::fromArray()->locale);
        self::assertSame('操作成功', $config->messages[200]);
        self::assertSame('strict', $config->codePolicy->value);
    }
}
