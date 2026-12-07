<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use RuntimeException;
use stdClass;
use tests\TestCase;

final class EnumLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        EnumLookup::flush();
    }

    protected function tearDown(): void
    {
        EnumLookup::flush();
        parent::tearDown();
    }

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
            EnumLookup::case(LocalizedResponseCode::class, 200101)
        );
    }

    public function testCaseKeepsStrictValueType(): void
    {
        self::assertNull(EnumLookup::case(NumericStringCodeFixture::class, 200101));
        self::assertSame(
            NumericStringCodeFixture::Success,
            EnumLookup::case(NumericStringCodeFixture::class, '200101')
        );
    }

    public function testDescriptionUsesEnumEnhance(): void
    {
        self::assertSame('登录成功', EnumLookup::description(LocalizedResponseCode::LoginSuccess, make_labels(), 'enums'));
    }

    public function testResponseStatusDescription(): void
    {
        self::assertSame('成功', EnumLookup::description(ResponseStatus::SUCCESS, make_labels(), 'enums'));
    }

    public function testDescriptionUsesScopedLabeler(): void
    {
        self::assertSame(
            '作用域消息',
            EnumLookup::description(LocalizedResponseCode::LoginSuccess, stub_labeler('作用域消息'), 'enums')
        );
    }

    public function testDescriptionFollowsLabelerReplacement(): void
    {
        self::assertSame('第一', EnumLookup::description(LocalizedResponseCode::LoginSuccess, stub_labeler('第一'), 'enums'));
        self::assertSame('第二', EnumLookup::description(LocalizedResponseCode::LoginSuccess, stub_labeler('第二'), 'enums'));
    }

    public function testCaseAcceptsStringBackedEnumInstance(): void
    {
        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, StringCodeFixture::Invalid)
        );
    }

    public function testCaseAcceptsNumericStringBackedEnumInstance(): void
    {
        self::assertSame(
            NumericStringCodeFixture::Success,
            EnumLookup::case(NumericStringCodeFixture::class, NumericStringCodeFixture::Success)
        );
    }

    public function testCaseAcceptsStringBackedValue(): void
    {
        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, 'abc')
        );
    }

    public function testCaseLookupIsStableAcrossRepeatedCalls(): void
    {
        $first = EnumLookup::case(StringCodeFixture::class, 'abc');

        self::assertSame(StringCodeFixture::Invalid, $first);
        self::assertSame($first, EnumLookup::case(StringCodeFixture::class, 'abc'));
    }

    public function testCaseIndexKeepsIntegerAndStringValuesApart(): void
    {
        EnumLookup::case(NumericStringCodeFixture::class, '200101');

        self::assertNull(EnumLookup::case(NumericStringCodeFixture::class, 200101));
        self::assertSame(
            NumericStringCodeFixture::Success,
            EnumLookup::case(NumericStringCodeFixture::class, '200101')
        );
    }

    public function testCaseReturnsNullForUnknownEnumClass(): void
    {
        self::assertNull(EnumLookup::case(stdClass::class, 200));
        self::assertNull(EnumLookup::case(stdClass::class, 200));
    }

    public function testCaseLookupRemainsStableForKnownAndUnknownClasses(): void
    {
        self::assertSame(
            LocalizedResponseCode::LoginSuccess,
            EnumLookup::case(LocalizedResponseCode::class, 200101)
        );
        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, 'abc')
        );
        self::assertNull(EnumLookup::case(stdClass::class, 200));
    }

    public function testIntAndStringBackedValuesResolveThroughTheirOwnPaths(): void
    {
        self::assertSame(
            LocalizedResponseCode::LoginSuccess,
            EnumLookup::case(LocalizedResponseCode::class, 200101)
        );
        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, 'abc')
        );
    }

    public function testCaseKeepsResolvingBothLookupPathsAfterProbe(): void
    {
        self::assertSame(
            LocalizedResponseCode::LoginSuccess,
            EnumLookup::case(LocalizedResponseCode::class, 200101)
        );
        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, 'abc')
        );
        self::assertNull(EnumLookup::case(stdClass::class, 200));
    }

    public function testLabelReturnsNullWhenLabelerThrows(): void
    {
        self::assertNull(
            EnumLookup::label(LocalizedResponseCode::LoginSuccess, throwing_labeler(), 'enums')
        );
    }

    public function testLabelReturnsNullForEmptyLocale(): void
    {
        self::assertNull(EnumLookup::label(LocalizedResponseCode::LoginSuccess, make_labels(), ''));
    }

    public function testLabelReturnsNullWhenLabelerReturnsNull(): void
    {
        self::assertNull(
            EnumLookup::label(LocalizedResponseCode::LoginSuccess, stub_labeler(null), 'enums')
        );
    }

    public function testEnumDescriptionReturnsNullWhenDescriptionThrows(): void
    {
        self::assertNull(EnumLookup::enumDescription(ThrowingDescribedCode::Expired, make_labels(), 'enums'));
    }

    public function testFallbackUsesCaseName(): void
    {
        self::assertSame('Loginsuccess', EnumLookup::fallback(LocalizedResponseCode::LoginSuccess));
    }

    public function testFallbackMatchesUpstreamTitleCaseAlgorithm(): void
    {
        self::assertSame('Server Busy', EnumLookup::fallback(UnderscoredCodeFixture::SERVER_BUSY));
    }

    public function testFallbackHandlesNonAsciiCaseNames(): void
    {
        // 与上游 EnumI18n 的 MB_CASE_TITLE 回退一致：非 ASCII 字符同样参与大小写转换。
        self::assertSame('Café Error', EnumLookup::fallback(UnderscoredCodeFixture::CAFÉ_ERROR));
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

enum ThrowingDescribedCode: int implements DescribedEnum
{
    case Expired = 401009;

    public function responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string
    {
        throw new RuntimeException('description failed');
    }
}

enum UnderscoredCodeFixture: int
{
    case SERVER_BUSY = 503001;
    case CAFÉ_ERROR = 400002;
}
