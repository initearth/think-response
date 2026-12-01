<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Value;

use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Value\Code;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{
    public function testStrictFailRejectsSuccessCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 4xx/5xx response code, got 302.');

        Code::forIntent(302, false, CodePolicy::Strict);
    }

    public function testStrictSuccessRejectsFailureCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx/3xx response code, got 500.');

        Code::forIntent(500, true, CodePolicy::Strict);
    }

    public function testStrictSuccessAcceptsRedirectCode(): void
    {
        $code = Code::forIntent(302, true, CodePolicy::Strict);

        self::assertSame(302, $code->value);
        self::assertSame(302, $code->httpStatus);
    }
}
