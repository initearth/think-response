<?php

declare(strict_types=1);

namespace tests\value;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{
    public function testStrictErrorRejectsNon4xxCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() requires a 4xx response code, got 302.');

        Code::forIntent(302, ResponseStatus::Error, CodePolicy::Strict);
    }

    public function testStrictFailRejectsNon5xxCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 5xx response code, got 422.');

        Code::forIntent(422, ResponseStatus::Fail, CodePolicy::Strict);
    }

    public function testStrictSuccessRejectsFailureCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx/3xx response code, got 500.');

        Code::forIntent(500, ResponseStatus::Success, CodePolicy::Strict);
    }

    public function testStrictSuccessAcceptsRedirectCode(): void
    {
        $code = Code::forIntent(302, ResponseStatus::Success, CodePolicy::Strict);

        self::assertSame(302, $code->value);
        self::assertSame(302, $code->httpStatus);
    }
}
