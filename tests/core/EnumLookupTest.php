<?php

declare(strict_types=1);

namespace tests\core;

use BackedEnum;
use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;
use Initearth\ThinkResponse\contract\DescribedEnum;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use InvalidArgumentException;
use ReflectionProperty;
use RuntimeException;
use stdClass;
use tests\TestCase;

final class EnumLookupTest extends TestCase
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

    public function testCaseIndexIsBuiltOncePerEnum(): void
    {
        $before = $this->index();

        self::assertSame(
            StringCodeFixture::Invalid,
            EnumLookup::case(StringCodeFixture::class, 'abc')
        );

        $after = $this->index();

        self::assertArrayHasKey(StringCodeFixture::class, $after);
        self::assertSame($before[StringCodeFixture::class] ?? null, $after[StringCodeFixture::class]);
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
    }

    public function testCaseProbeIsRecordedPerEnumClass(): void
    {
        EnumLookup::case(LocalizedResponseCode::class, 200101);
        EnumLookup::case(StringCodeFixture::class, 'abc');
        EnumLookup::case(stdClass::class, 200);

        $cache = $this->probeCache();

        self::assertArrayHasKey(LocalizedResponseCode::class, $cache);
        self::assertArrayHasKey(StringCodeFixture::class, $cache);
        self::assertArrayHasKey(stdClass::class, $cache);
        self::assertSame(LocalizedResponseCode::class, $cache[LocalizedResponseCode::class]['class']);
        self::assertSame(StringCodeFixture::class, $cache[StringCodeFixture::class]['class']);
        self::assertNull($cache[stdClass::class]['class']);
    }

    public function testCaseProbeIsReusedInsteadOfRebuilt(): void
    {
        EnumLookup::case(LocalizedResponseCode::class, 200101);

        $before = $this->probeCache()[LocalizedResponseCode::class]['tryFromValue'];
        self::assertNotNull($before);

        EnumLookup::case(LocalizedResponseCode::class, 200101);

        $after = $this->probeCache()[LocalizedResponseCode::class]['tryFromValue'];

        // 闭包实例相同，说明探测结果被复用而不是重新绑定。
        self::assertSame($before, $after);
    }

    public function testCaseProbeDetectsTryFromValueSupport(): void
    {
        EnumLookup::case(LocalizedResponseCode::class, 200101);
        EnumLookup::case(StringCodeFixture::class, 'abc');

        $cache = $this->probeCache();

        self::assertNotNull($cache[LocalizedResponseCode::class]['tryFromValue']);
        self::assertNull($cache[StringCodeFixture::class]['tryFromValue']);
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

    /**
     * @return array<string, array<string, BackedEnum>>
     */
    private function index(): array
    {
        $property = new ReflectionProperty(EnumLookup::class, 'index');
        $value    = $property->getValue();

        self::assertIsArray($value);

        /** @var array<string, array<string, BackedEnum>> $value */
        return $value;
    }

    /**
     * @return array<string, array{class: (class-string<BackedEnum>)|null, tryFromValue: (callable(int|string): mixed)|null}>
     */
    private function probeCache(): array
    {
        $property = new ReflectionProperty(EnumLookup::class, 'probe');
        $value    = $property->getValue();

        self::assertIsArray($value);

        /** @var array<string, array{class: (class-string<BackedEnum>)|null, tryFromValue: (callable(int|string): mixed)|null}> $value */
        return $value;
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
