<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ResponseIntent;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\HttpStatusCache;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use tests\TestCase;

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

    public function testParseDerivesHttpStatusFromCodePrefix(): void
    {
        foreach ([100, 200, 204, 302, 400, 404, 422, 500, 503] as $code) {
            $parsed = Code::parse($code);

            self::assertSame($code, $parsed->httpStatus, (string) $code);
        }
    }

    public function testParseDerivesHttpStatusFromBusinessCodePrefix(): void
    {
        foreach ([100000, 200101, 302001, 404001, 500102] as $code) {
            $parsed = Code::parse($code);

            self::assertSame(intdiv($code, 1000), $parsed->httpStatus, (string) $code);
        }
    }

    public function testParseRejectsCodesOutsideSupportedRanges(): void
    {
        foreach ([0, 99, 600, 99999, 600000, 999999] as $code) {
            try {
                Code::parse($code);
                self::fail('Expected code ' . $code . ' to be rejected.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Invalid response code: ' . $code, $error->getMessage());
            }
        }
    }

    public function testCoercePolicyNormalizesRejectedCodesToServerError(): void
    {
        foreach ([0, 99, 600, 99999, 600000, 999999] as $code) {
            $parsed = Code::parse($code, CodePolicy::COERCE);

            self::assertSame(500, $parsed->value, (string) $code);
            self::assertSame(500, $parsed->httpStatus, (string) $code);
        }
    }

    public function testRepeatedParsingKeepsHttpStatusStable(): void
    {
        $first = Code::parse(504001);

        self::assertSame(504, $first->httpStatus);
        self::assertSame($first->httpStatus, Code::parse(504001)->httpStatus);
    }

    public function testRepeatedParsingKeepsResponseStatusStable(): void
    {
        $first = Code::parse(413001);

        self::assertSame(ResponseStatus::ERROR, $first->status);
        self::assertSame($first->status, Code::parse(413001)->status);
    }

    public function testInvalidHttpStatusPrefixReturnsNull(): void
    {
        self::assertNull(HttpStatusCache::httpStatus(999));
    }

    public function testOutOfRangeHttpStatusFallsBackToSuccess(): void
    {
        self::assertSame(ResponseStatus::SUCCESS, HttpStatusCache::responseStatus(99));
    }

    public function testParseIsStableAcrossRepeatedCalls(): void
    {
        foreach ([200101, 404001, 500102] as $code) {
            $first  = Code::parse($code);
            $second = Code::parse($code);

            self::assertSame($first->value, $second->value, (string) $code);
            self::assertSame($first->httpStatus, $second->httpStatus, (string) $code);
            self::assertSame($first->status, $second->status, (string) $code);
        }
    }

    public function testIsValidAgreesWithParsedHttpStatus(): void
    {
        foreach ([200 => 200, 200101 => 200, 404001 => 404, 500102 => 500] as $code => $expectedStatus) {
            self::assertTrue(Code::isValid($code), (string) $code);
            self::assertSame($expectedStatus, Code::httpStatus($code), (string) $code);
        }

        foreach ([0, 99, 600, 99999, 600000, 999999] as $code) {
            self::assertFalse(Code::isValid($code), (string) $code);
        }
    }
}
