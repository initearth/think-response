<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\support\formatting\MessageResolver;
use Initearth\ThinkResponse\support\NullEnumLabeler;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use tests\TestCase;

final class StatusTest extends TestCase
{
    public function testBuiltInMessages(): void
    {
        self::assertSame('操作成功', $this->resolveMessage(200, make_labels()));
        self::assertSame('验证失败', $this->resolveMessage(422, make_labels()));
        self::assertSame('服务器内部错误', $this->resolveMessage(500, make_labels()));
    }

    public function testMessageFromInjectedLabeler(): void
    {
        self::assertSame('需要付款', $this->resolveMessage(402, stub_labeler('需要付款')));
    }

    public function testMessageReadsFromLanguagePack(): void
    {
        self::assertSame('需要付款', $this->resolveMessage(402, make_labels()));
    }

    public function testMessageFallsBackToDefault(): void
    {
        self::assertSame('fallback', $this->resolveMessage(418, make_labels(), 'fallback'));
        self::assertSame('请求处理失败', $this->resolveMessage(418, make_labels()));
    }

    public function testHttpPrefix(): void
    {
        self::assertSame(200, Code::httpStatus(200101));
        self::assertSame(404, Code::httpStatus(404001));
        self::assertSame(500, Code::httpStatus(500102));
        self::assertSame(200, Code::httpStatus(200));
    }

    public function testHttpPrefixFallsBackTo500ForInvalidPrefix(): void
    {
        self::assertSame(500, Code::httpStatus(299999));
        self::assertSame(500, Code::httpStatus(0));
        self::assertSame(500, Code::httpStatus(999));
    }

    public function testBusinessStatus(): void
    {
        self::assertSame('success', Code::status(200101)->value);
        self::assertSame('error', Code::status(404001)->value);
        self::assertSame('fail', Code::status(500102)->value);
    }

    public function testStatusEnum(): void
    {
        self::assertSame('success', Code::status(200101)->value);
        self::assertSame('error', Code::status(404001)->value);
        self::assertSame('fail', Code::status(500102)->value);
    }

    public function testBuiltInMessagesMatchUpstreamHttpStatusCodeDefaults(): void
    {
        foreach (HttpStatusCode::defaultMessages() as $name => $text) {
            $code = HttpStatusCode::fromName($name)->value;

            // 1xx 协议级状态码不承载业务语义，MessageResolver 有意返回默认消息而非 HTTP 文案。
            if ($code < 200) {
                continue;
            }

            self::assertSame($text, $this->resolveMessage($code, new NullEnumLabeler()), $name);
        }
    }

    public function testUpstreamHttpStatusCodeMessagesAreCovered(): void
    {
        self::assertNotSame([], HttpStatusCode::defaultMessages());
        self::assertSame('操作成功', $this->resolveMessage(200, new NullEnumLabeler()));
        self::assertSame('网关超时', $this->resolveMessage(504, new NullEnumLabeler()));
    }

    private function resolveMessage(int $httpCode, EnumLabeler $labeler, string $default = ''): string
    {
        $config = ResponseConfig::fromArray([
            'messages'        => [],
            'default_message' => ['success' => $default, 'error' => $default, 'fail' => $default],
        ]);

        $resolver = new MessageResolver($config, $labeler, new ResponseContext());

        return $resolver->resolve(Code::parse($httpCode), '');
    }
}
