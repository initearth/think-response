<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\support\NullEnumLabeler;
use Initearth\ThinkResponse\support\Status;
use tests\TestCase;

final class StatusTest extends TestCase
{
    public function testBuiltInMessages(): void
    {
        self::assertSame('操作成功', Status::message(200, make_labels()));
        self::assertSame('验证失败', Status::message(422, make_labels()));
        self::assertSame('服务器内部错误', Status::message(500, make_labels()));
    }

    public function testMessageFromInjectedLabeler(): void
    {
        self::assertSame('需要付款', Status::message(402, stub_labeler('需要付款'), 'fallback'));
    }

    public function testMessageReadsFromLanguagePack(): void
    {
        self::assertSame('需要付款', Status::message(402, make_labels(), 'fallback'));
    }

    public function testMessageFallsBackToDefault(): void
    {
        self::assertSame('fallback', Status::message(418, make_labels(), 'fallback'));
        self::assertSame('请求处理失败', Status::message(418, make_labels()));
    }

    public function testHttpPrefix(): void
    {
        self::assertSame(200, Status::httpPrefix(200101));
        self::assertSame(404, Status::httpPrefix(404001));
        self::assertSame(500, Status::httpPrefix(500102));
        self::assertSame(200, Status::httpPrefix(200));
    }

    public function testHttpPrefixFallsBackTo500ForInvalidPrefix(): void
    {
        self::assertSame(500, Status::httpPrefix(299999));
        self::assertSame(500, Status::httpPrefix(0));
        self::assertSame(500, Status::httpPrefix(999));
    }

    public function testBusinessStatus(): void
    {
        self::assertSame('success', Status::businessStatus(200101));
        self::assertSame('error', Status::businessStatus(404001));
        self::assertSame('fail', Status::businessStatus(500102));
    }

    public function testStatusEnum(): void
    {
        self::assertSame('success', Status::status(200101)->value);
        self::assertSame('error', Status::status(404001)->value);
        self::assertSame('fail', Status::status(500102)->value);
    }

    public function testBuiltInMessagesMatchUpstreamHttpStatusCodeDefaults(): void
    {
        foreach (HttpStatusCode::defaultMessages() as $name => $text) {
            $code = HttpStatusCode::fromName($name)->value;

            self::assertSame($text, Status::message($code, new NullEnumLabeler()), $name);
        }
    }

    public function testUpstreamHttpStatusCodeMessagesAreCovered(): void
    {
        self::assertNotSame([], HttpStatusCode::defaultMessages());
        self::assertSame('操作成功', Status::message(200, new NullEnumLabeler()));
        self::assertSame('网关超时', Status::message(504, new NullEnumLabeler()));
    }
}
