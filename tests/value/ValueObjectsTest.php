<?php

declare(strict_types=1);

namespace tests\value;

use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use PHPUnit\Framework\TestCase;

final class ValueObjectsTest extends TestCase
{
    public function testCodeDerivesHttpStatusFromBusinessCode(): void
    {
        self::assertSame(200, Code::parse(200101)->httpStatus);
        self::assertSame(404, Code::parse(404001)->httpStatus);
        self::assertSame(500, Code::parse(500102)->httpStatus);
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
