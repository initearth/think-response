<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\traits\EnumEnhance;
use Initearth\ThinkResponse\Enums\ResponseStatus;
use Initearth\ThinkResponse\Support\ResponseCode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use think\facade\Lang;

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

    public function testNormalize(): void
    {
        self::assertSame(200101, ResponseCode::normalize(200101));
        self::assertSame(500, ResponseCode::normalize(0));
    }

    public function testStrictNormalizeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ResponseCode::normalize(0, true);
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

    public function testDescriptionUsesEnumEnhance(): void
    {
        Lang::$messages['enums.' . LocalizedResponseCode::class . '.i:200101'] = '登录成功';

        self::assertSame('登录成功', ResponseCode::description(LocalizedResponseCode::LoginSuccess, 'enums'));
    }

    public function testResponseStatusDescription(): void
    {
        Lang::$messages['enums.' . ResponseStatus::class . '.s:success'] = '成功';

        self::assertSame('成功', ResponseCode::description(ResponseStatus::Success, 'enums'));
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
