<?php

declare(strict_types=1);

namespace tests\support;

use Initearth\ThinkEnums\EnhancedEnum;
use Initearth\ThinkEnums\EnumEnhance;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\ResponseCode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ResponseCodeTest extends TestCase
{
    public function testValueFromBackedEnum(): void
    {
        self::assertSame(200101, ResponseCode::value(LocalizedResponseCode::LoginSuccess));
    }

    public function testHttpStatus(): void
    {
        self::assertSame(200, ResponseCode::httpStatus(200101));
        self::assertSame(404, ResponseCode::httpStatus(404001));
        self::assertSame(500, ResponseCode::httpStatus(999999));
    }

    public function testStatus(): void
    {
        self::assertSame(ResponseStatus::Success, ResponseCode::status(200101));
        self::assertSame(ResponseStatus::Error, ResponseCode::status(422001));
        self::assertSame(ResponseStatus::Fail, ResponseCode::status(500102));
    }

    public function testIsValid(): void
    {
        self::assertTrue(ResponseCode::isValid(200));
        self::assertTrue(ResponseCode::isValid(200101));
        self::assertFalse(ResponseCode::isValid(0));
        self::assertFalse(ResponseCode::isValid(299999));
    }

    public function testValueRejectsNumericStringEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ResponseCode::value(NumericStringCodeFixture::Success);
    }

    public function testValueRejectsNonNumericStringEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ResponseCode::value(StringCodeFixture::Invalid);
    }

    public function testCaseUsesEnumEnhanceFromValue(): void
    {
        self::assertSame(
            LocalizedResponseCode::LoginSuccess,
            ResponseCode::case(LocalizedResponseCode::class, 200101)
        );
    }

    public function testCaseKeepsStrictValueType(): void
    {
        self::assertNull(ResponseCode::case(NumericStringCodeFixture::class, 200101));
        self::assertSame(
            NumericStringCodeFixture::Success,
            ResponseCode::case(NumericStringCodeFixture::class, '200101')
        );
    }

    public function testDescriptionUsesEnumEnhance(): void
    {
        self::assertSame('登录成功', ResponseCode::description(LocalizedResponseCode::LoginSuccess, labels(), 'enums'));
    }

    public function testResponseStatusDescription(): void
    {
        self::assertSame('成功', ResponseCode::description(ResponseStatus::Success, labels(), 'enums'));
    }

    public function testDescriptionUsesScopedLabeler(): void
    {
        self::assertSame(
            '作用域消息',
            ResponseCode::description(LocalizedResponseCode::LoginSuccess, stubLabeler('作用域消息'), 'enums')
        );
    }

    public function testDescriptionFollowsLabelerReplacement(): void
    {
        self::assertSame('第一', ResponseCode::description(LocalizedResponseCode::LoginSuccess, stubLabeler('第一'), 'enums'));
        self::assertSame('第二', ResponseCode::description(LocalizedResponseCode::LoginSuccess, stubLabeler('第二'), 'enums'));
    }

    public function testFallbackUsesCaseName(): void
    {
        self::assertSame('Loginsuccess', ResponseCode::fallback(LocalizedResponseCode::LoginSuccess));
    }
}

enum LocalizedResponseCode: int implements EnhancedEnum
{
    use EnumEnhance;

    case LoginSuccess = 200101;
}

enum StringCodeFixture: string
{
    case Invalid = 'abc';
}

enum NumericStringCodeFixture: string
{
    case Success = '200101';
}
