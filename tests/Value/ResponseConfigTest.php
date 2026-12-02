<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Value;

use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Support\Formatting\FieldMapper;
use Initearth\ThinkResponse\Value\ExceptionConfig;
use Initearth\ThinkResponse\Value\ExceptionMapping;
use Initearth\ThinkResponse\Value\ResponseConfig;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use think\exception\ValidateException;

final class ResponseConfigTest extends TestCase
{
    public function testErrorCodeAcceptsNumericStringFromEnv(): void
    {
        $config = ResponseConfig::fromArray(['error_code' => '200']);

        self::assertSame(HttpStatusPolicy::Always200, $config->httpStatusPolicy);
    }

    public function testErrorCodeAcceptsFalseString(): void
    {
        $config = ResponseConfig::fromArray(['error_code' => 'false']);

        self::assertSame(HttpStatusPolicy::Strict, $config->httpStatusPolicy);
    }

    public function testErrorCodeRejectsUnsupportedString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.error_code must be false, 200 or 500.');

        ResponseConfig::fromArray(['error_code' => '418']);
    }

    public function testStrictCodeAcceptsBooleanStrings(): void
    {
        self::assertSame(CodePolicy::Strict, ResponseConfig::fromArray(['strict_code' => 'true'])->codePolicy);
        self::assertSame(CodePolicy::Strict, ResponseConfig::fromArray(['strict_code' => 'on'])->codePolicy);
        self::assertSame(CodePolicy::Coerce, ResponseConfig::fromArray(['strict_code' => 'false'])->codePolicy);
        self::assertSame(CodePolicy::Coerce, ResponseConfig::fromArray(['strict_code' => 'off'])->codePolicy);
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
                'enable'       => 'false',
                'override'     => 'on',
                'always'       => 'true',
                'debug'        => 'false',
                'debug_detail' => 'yes',
                'map_merge'    => false,
                'map'          => [
                    ValidateException::class => [
                        'code'    => 422001,
                        'message' => '验证失败',
                        'expose'  => 'true',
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

    public function testFieldShowAcceptsBooleanString(): void
    {
        $config = ResponseConfig::fromArray([
            'fields' => ['error' => ['show' => 'false']],
        ]);
        $mapper = new FieldMapper($config->fields());

        $result = $mapper->map([
            'status'  => 'success',
            'code'    => 200,
            'message' => 'ok',
            'data'    => (object) [],
            'error'   => ['detail' => 'x'],
        ]);

        self::assertArrayNotHasKey('error', $result);
    }
}
