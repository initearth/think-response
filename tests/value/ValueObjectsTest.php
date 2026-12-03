<?php

declare(strict_types=1);

namespace tests\value;

use Initearth\ThinkResponse\enums\HttpStatusPolicy;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;

final class ValueObjectsTest extends TestCase
{
    public function testCodeDerivesHttpStatusFromBusinessCode(): void
    {
        self::assertSame(200, Code::from(200101)->httpStatus);
        self::assertSame(404, Code::from(404001)->httpStatus);
        self::assertSame(500, Code::from(500102)->httpStatus);
    }

    public function testHttpStatusPolicyOnlyRewritesFailureResponses(): void
    {
        self::assertSame(200, Code::from(200101)->httpStatusFor(HttpStatusPolicy::Always200));
        self::assertSame(200, Code::from(404001)->httpStatusFor(HttpStatusPolicy::Always200));
        self::assertSame(500, Code::from(404001)->httpStatusFor(HttpStatusPolicy::Always500));
    }

    public function testResponseConfigExposesMessagesAndDefaultsThroughPropertyHooks(): void
    {
        $config = ResponseConfig::fromArray([
            'messages'        => [200101 => '登录成功'],
            'default_message' => ['success' => '默认成功'],
        ]);

        self::assertSame('登录成功', $config->messages[200101]);
        self::assertSame('默认成功', $config->defaultMessages['success']);
        self::assertSame('enums', $config->locale);
    }
}
