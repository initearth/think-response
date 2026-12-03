<?php

declare(strict_types=1);

namespace tests\value;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CodeTest extends TestCase
{
    public function testStrictErrorRejectsNon4xxCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error() requires a 4xx response code, got 302.');

        Code::forIntent(302, ResponseIntent::ERROR, CodePolicy::STRICT);
    }

    public function testStrictFailRejectsNon5xxCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fail() requires a 5xx response code, got 422.');

        Code::forIntent(422, ResponseIntent::FAIL, CodePolicy::STRICT);
    }

    public function testStrictSuccessRejectsRedirectCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx response code, got 302.');

        Code::forIntent(302, ResponseIntent::SUCCESS, CodePolicy::STRICT);
    }

    public function testStrictSuccessRejectsFailureCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('success() requires a 1xx/2xx response code, got 500.');

        Code::forIntent(500, ResponseIntent::SUCCESS, CodePolicy::STRICT);
    }

    public function testStrictRedirectAcceptsRedirectCode(): void
    {
        $code = Code::forIntent(302, ResponseIntent::REDIRECT, CodePolicy::STRICT);

        self::assertSame(302, $code->value);
        self::assertSame(302, $code->httpStatus);
    }

    public function testStrictRedirectRejectsSuccessCodeWithAccurateMessage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('redirect() requires a 3xx response code, got 200.');

        Code::forIntent(200, ResponseIntent::REDIRECT, CodePolicy::STRICT);
    }
}
