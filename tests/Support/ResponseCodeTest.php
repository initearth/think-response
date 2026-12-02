<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Support;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;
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
        Lang::$messages['enums.' . LocalizedResponseCode::class . '.i:200101'] = '登录成功';

        self::assertSame('登录成功', ResponseCode::description(LocalizedResponseCode::LoginSuccess, 'enums'));
    }

    public function testResponseStatusDescription(): void
    {
        Lang::$messages['enums.' . ResponseStatus::class . '.s:success'] = '成功';

        self::assertSame('成功', ResponseCode::description(ResponseStatus::Success, 'enums'));
    }

    public function testDescriptionUsesScopedProvider(): void
    {
        $key = EnumTranslationKey::forCase(LocalizedResponseCode::LoginSuccess, 'enums');
        $provider = new class ($key) implements TranslationProvider {
            public function __construct(private readonly string $key)
            {
            }

            public function translate(string $key): ?string
            {
                return $key === $this->key ? '作用域消息' : null;
            }

            public function cacheKey(): string
            {
                return 'scoped-test';
            }

            public function identity(): string
            {
                return self::class;
            }
        };

        $message = TranslationProviderRegistry::withProvider(
            $provider,
            static fn (): ?string => ResponseCode::description(LocalizedResponseCode::LoginSuccess, 'enums')
        );

        self::assertSame('作用域消息', $message);
    }

    public function testDescriptionFollowsProviderReplacementWithSameCacheKey(): void
    {
        $provider = static function (string $value): TranslationProvider {
            return new class ($value) implements TranslationProvider {
                public function __construct(private readonly string $value)
                {
                }

                public function translate(string $key): string
                {
                    return $this->value;
                }

                public function cacheKey(): string
                {
                    return 'same-cache-key';
                }

                public function identity(): string
                {
                    return self::class;
                }
            };
        };

        TranslationProviderRegistry::set($provider('第一'));
        self::assertSame('第一', ResponseCode::description(LocalizedResponseCode::LoginSuccess, 'enums'));

        TranslationProviderRegistry::set($provider('第二'));
        self::assertSame('第二', ResponseCode::description(LocalizedResponseCode::LoginSuccess, 'enums'));

        TranslationProviderRegistry::reset();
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
