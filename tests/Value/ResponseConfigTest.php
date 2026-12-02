<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Value;

use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Value\ExceptionConfig;
use Initearth\ThinkResponse\Value\ExceptionMapping;
use Initearth\ThinkResponse\Value\ResponseConfig;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use think\exception\ValidateException;

final class ResponseConfigTest extends TestCase
{
    public function testHttpStatusPolicy(): void
    {
        self::assertSame(HttpStatusPolicy::Strict, ResponseConfig::fromArray()->httpStatusPolicy);
        self::assertSame(HttpStatusPolicy::Strict, ResponseConfig::fromArray(['http_status' => 'strict'])->httpStatusPolicy);
        self::assertSame(HttpStatusPolicy::Always200, ResponseConfig::fromArray(['http_status' => 'always_200'])->httpStatusPolicy);
        self::assertSame(HttpStatusPolicy::Always500, ResponseConfig::fromArray(['http_status' => 'always_500'])->httpStatusPolicy);
    }

    public function testLegacyHttpStatusValuesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.http_status must be strict, always_200 or always_500.');

        ResponseConfig::fromArray(['http_status' => '200']);
    }

    public function testLegacyErrorKeyIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response config key: error_code');

        ResponseConfig::fromArray(['error_code' => false]);
    }

    public function testStrictCodeRequiresBoolean(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.strict_code must be a boolean.');

        ResponseConfig::fromArray(['strict_code' => 'true']);
    }

    public function testStrictCodeAcceptsBoolean(): void
    {
        self::assertSame(CodePolicy::Strict, ResponseConfig::fromArray(['strict_code' => true])->codePolicy);
        self::assertSame(CodePolicy::Coerce, ResponseConfig::fromArray(['strict_code' => false])->codePolicy);
    }

    public function testExceptionConfigIsTypedAndUsesConfigFileAsSingleSource(): void
    {
        $default = ResponseConfig::fromArray();

        self::assertInstanceOf(ExceptionConfig::class, $default->exception);
        self::assertTrue($default->exception->enable);
        self::assertFalse($default->exception->override);
        self::assertFalse($default->exception->always);
        self::assertNull($default->exception->debug);
        self::assertFalse($default->exception->debugDetail);
        self::assertTrue($default->exception->mapMerge);
        self::assertArrayHasKey(ValidateException::class, $default->exception->map);
        self::assertInstanceOf(ExceptionMapping::class, $default->exception->map[ValidateException::class]);
    }

    public function testExceptionConfigParsesOverridesAndMapReplacement(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => [
                'enable'       => false,
                'override'     => true,
                'always'       => true,
                'debug'        => false,
                'debug_detail' => true,
                'map_merge'    => false,
                'map'          => [
                    ValidateException::class => [
                        'code'    => 422001,
                        'message' => '验证失败',
                        'expose'  => true,
                        'error'   => null,
                    ],
                ],
            ],
        ]);

        self::assertFalse($config->exception->enable);
        self::assertTrue($config->exception->override);
        self::assertTrue($config->exception->always);
        self::assertFalse($config->exception->debug);
        self::assertTrue($config->exception->debugDetail);
        self::assertFalse($config->exception->mapMerge);
        self::assertCount(1, $config->exception->map);

        $mapping = $config->exception->map[ValidateException::class];
        self::assertSame(422001, $mapping->code);
        self::assertSame('验证失败', $mapping->message);
        self::assertTrue($mapping->expose);
        self::assertNull($mapping->error);
        self::assertTrue($mapping->hasError);
    }

    public function testExceptionConfigRejectsStringBooleans(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.enable must be a boolean.');

        ResponseConfig::fromArray(['exception' => ['enable' => 'false']]);
    }

    public function testExceptionMapRejectsNumericStringCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ResponseConfig::fromArray([
            'strict_code' => true,
            'exception' => [
                'map' => [
                    ValidateException::class => ['code' => '422001'],
                ],
            ],
        ]);
    }

    public function testFieldConfigIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response config key: fields');

        ResponseConfig::fromArray(['fields' => []]);
    }

    public function testHttpStatusRequiresString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.http_status must be a string.');

        ResponseConfig::fromArray(['http_status' => false]);
    }

    public function testExceptionMustBeArray(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception must be an array.');

        ResponseConfig::fromArray(['exception' => 'bad']);
    }

    public function testEnumMustBeList(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.enum must be a list of backed enum classes.');

        ResponseConfig::fromArray(['enum' => ['first' => \stdClass::class]]);
    }

    public function testLocaleMustBeNonEmptyString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.locale must be a non-empty string.');

        ResponseConfig::fromArray(['locale' => '']);
    }

    public function testEnumOutputRejectsUnknownValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.enum_output must be value, description or label_value.');

        ResponseConfig::fromArray(['enum_output' => 'label']);
    }

    public function testExceptionRejectsUnknownKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response.exception config key: unknown');

        ResponseConfig::fromArray(['exception' => ['unknown' => true]]);
    }

    public function testExceptionDebugMustBeBooleanOrNull(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.debug must be a boolean or null.');

        ResponseConfig::fromArray(['exception' => ['debug' => 'true']]);
    }

    public function testExceptionMapMustBeArray(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.map must be an array.');

        ResponseConfig::fromArray(['exception' => ['map' => 'bad']]);
    }

    public function testMappingRejectsUnknownKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response.exception.map key: unknown');

        ResponseConfig::fromArray([
            'exception' => [
                'map' => [
                    ValidateException::class => ['unknown' => 1],
                ],
            ],
        ]);
    }

    public function testMappingMessageMustBeString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.map message must be a string.');

        ResponseConfig::fromArray([
            'exception' => [
                'map' => [
                    ValidateException::class => ['message' => 123],
                ],
            ],
        ]);
    }

    public function testMappingExposeMustBeBoolean(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.map expose must be a boolean.');

        ResponseConfig::fromArray([
            'exception' => [
                'map' => [
                    ValidateException::class => ['expose' => 'true'],
                ],
            ],
        ]);
    }

    public function testExceptionMapCoercesInvalidCodeWhenNotStrict(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => [
                'map' => [
                    ValidateException::class => ['code' => '422'],
                ],
            ],
        ]);

        self::assertSame(500, $config->exception->map[ValidateException::class]->code);
    }

    public function testInvalidExceptionClassIsIgnored(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => [
                'map_merge' => false,
                'map' => [
                    'NotAnExceptionClass' => ['code' => 500],
                ],
            ],
        ]);

        self::assertSame([], $config->exception->map);
    }
}
