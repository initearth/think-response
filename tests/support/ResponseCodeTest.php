<?php

declare(strict_types=1);

namespace tests\support;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\ResponseCode;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ResponseCodeTest extends TestCase
{
    public function testValueFromBackedEnum(): void
    {
        self::assertSame(200101, Code::value(LocalizedResponseCode::LoginSuccess));
    }

    public function testHttpStatus(): void
    {
        self::assertSame(200, Code::httpStatus(200101));
        self::assertSame(404, Code::httpStatus(404001));
        self::assertSame(500, Code::httpStatus(999999));
    }

    public function testStatus(): void
    {
        self::assertSame(ResponseStatus::SUCCESS, Code::status(200101));
        self::assertSame(ResponseStatus::ERROR, Code::status(422001));
        self::assertSame(ResponseStatus::FAIL, Code::status(500102));
    }

    public function testIsValid(): void
    {
        self::assertTrue(Code::isValid(200));
        self::assertTrue(Code::isValid(200101));
        self::assertFalse(Code::isValid(0));
        self::assertFalse(Code::isValid(299999));
    }

    public function testValueRejectsNumericStringEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Code::value(NumericStringCodeFixture::Success);
    }

    public function testValueRejectsNonNumericStringEnum(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Code::value(StringCodeFixture::Invalid);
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
        self::assertSame('登录成功', ResponseCode::description(LocalizedResponseCode::LoginSuccess, make_labels(), 'enums'));
    }

    public function testResponseStatusDescription(): void
    {
        self::assertSame('成功', ResponseCode::description(ResponseStatus::SUCCESS, make_labels(), 'enums'));
    }

    public function testDescriptionUsesScopedLabeler(): void
    {
        self::assertSame(
            '作用域消息',
            ResponseCode::description(LocalizedResponseCode::LoginSuccess, stub_labeler('作用域消息'), 'enums')
        );
    }

    public function testDescriptionFollowsLabelerReplacement(): void
    {
        self::assertSame('第一', ResponseCode::description(LocalizedResponseCode::LoginSuccess, stub_labeler('第一'), 'enums'));
        self::assertSame('第二', ResponseCode::description(LocalizedResponseCode::LoginSuccess, stub_labeler('第二'), 'enums'));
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
