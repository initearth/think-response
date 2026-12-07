<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\enums\CodePolicy;
use Initearth\ThinkResponse\enums\ExceptionJsonMode;
use Initearth\ThinkResponse\value\ExceptionConfig;
use Initearth\ThinkResponse\value\ExceptionError;
use Initearth\ThinkResponse\value\ExceptionMapping;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;
use InvalidArgumentException;
use tests\TestCase;
use think\exception\ValidateException;

final class ResponseConfigTest extends TestCase
{
    public function testLegacyErrorKeyIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response config key: error_code');

        ResponseConfig::fromArray(['error_code' => false]);
    }

    public function testCodePolicyRejectsUnknownValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.code_policy must be strict or coerce.');

        ResponseConfig::fromArray(['code_policy' => 'invalid']);
    }

    public function testCodePolicyAcceptsStrictAndCoerce(): void
    {
        self::assertSame(CodePolicy::STRICT, ResponseConfig::fromArray(['code_policy' => 'strict'])->codePolicy);
        self::assertSame(CodePolicy::COERCE, ResponseConfig::fromArray(['code_policy' => 'coerce'])->codePolicy);
        self::assertSame(CodePolicy::STRICT, ResponseConfig::fromArray()->codePolicy);
    }

    public function testExceptionConfigIsTypedAndUsesConfigFileAsSingleSource(): void
    {
        $default = ResponseConfig::fromArray();

        self::assertInstanceOf(ExceptionConfig::class, $default->exception);
        self::assertFalse($default->exception->enable);
        self::assertSame(ExceptionJsonMode::NEGOTIATE, $default->exception->jsonMode);
        self::assertNull($default->exception->debug);
        self::assertArrayHasKey(ValidateException::class, $default->exception->map);
        $defaultMapping = $default->exception->map[ValidateException::class];
        self::assertInstanceOf(ExceptionMapping::class, $defaultMapping);
        self::assertFalse($defaultMapping->error->present);
        self::assertNull($defaultMapping->error->value);
    }

    public function testExceptionConfigParsesOverridesAndMap(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => [
                'enable'    => false,
                'json_mode' => 'always',
                'debug'     => false,
                'map'       => [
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
        self::assertSame(ExceptionJsonMode::ALWAYS, $config->exception->jsonMode);
        self::assertFalse($config->exception->debug);
        self::assertCount(1, $config->exception->map);

        $mapping = $config->exception->map[ValidateException::class];
        self::assertSame(422001, $mapping->code);
        self::assertSame('验证失败', $mapping->message);
        self::assertTrue($mapping->expose);
        self::assertInstanceOf(ExceptionError::class, $mapping->error);
        self::assertTrue($mapping->error->present);
        self::assertNull($mapping->error->value);
    }

    public function testExceptionConfigRejectsStringBooleans(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.enable must be a boolean.');

        ResponseConfig::fromArray(['exception' => ['enable' => 'false']]);
    }

    public function testJsonModeRejectsUnknownValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.exception.json_mode must be negotiate, always or never.');

        ResponseConfig::fromArray(['exception' => ['json_mode' => 'auto']]);
    }

    public function testExceptionMapRejectsNumericStringCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ResponseConfig::fromArray([
            'code_policy' => 'strict',
            'exception' => [
                'map' => [
                    ValidateException::class => ['code' => '422001'],
                ],
            ],
        ]);
    }

    public function testExceptionMapRejectsStringBackedEnumCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches(
            '/code enum ' . preg_quote(StringBackedErrorCode::class, '/')
            . '::FAILED must have an integer-backed value/'
        );

        ResponseConfig::fromArray([
            'code_policy' => 'strict',
            'exception'   => [
                'map' => [
                    ValidateException::class => ['code' => StringBackedErrorCode::FAILED],
                ],
            ],
        ]);
    }

    public function testExceptionMapCoercesStringBackedEnumCodeWhenNotStrict(): void
    {
        $config = ResponseConfig::fromArray([
            'code_policy' => 'coerce',
            'exception'   => [
                'map' => [
                    ValidateException::class => ['code' => StringBackedErrorCode::FAILED],
                ],
            ],
        ]);

        self::assertSame(500, $config->exception->map[ValidateException::class]->code);
    }

    public function testFieldConfigIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown response config key: fields');

        ResponseConfig::fromArray(['fields' => []]);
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

        ResponseContext::fromArray(['locale' => '']);
    }

    public function testEnumOutputRejectsUnknownValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.enum_output must be value, description or label_value.');

        ResponseConfig::fromArray(['enum_output' => 'label']);
    }

    public function testTemplatePathDefaultsToEmptyStringAndCanBeOverridden(): void
    {
        self::assertSame('', ResponseConfig::fromArray()->templatePath);
        self::assertSame('/tmp/views', ResponseConfig::fromArray(['template_path' => '/tmp/views'])->templatePath);
    }

    public function testTemplatePathMustBeString(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('response.template_path must be a string.');

        ResponseConfig::fromArray(['template_path' => []]);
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
            'code_policy' => 'coerce',
            'exception'   => [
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

                'map' => [
                    'NotAnExceptionClass' => ['code' => 500],
                ],
            ],
        ]);

        self::assertSame([], $config->exception->map);
    }

    public function testMessagesBlockReplacesTheBundledDefaultsAsAWhole(): void
    {
        $config = ResponseConfig::fromArray([
            'messages' => [200 => '自定义成功'],
        ]);

        self::assertSame([200 => '自定义成功'], $config->messages);
        self::assertArrayNotHasKey(500, $config->messages);
    }

    public function testDefaultMessageBlockReplacesTheBundledDefaultsAsAWhole(): void
    {
        $config = ResponseConfig::fromArray([
            'default_message' => ['error' => '出错了'],
        ]);

        self::assertSame(['error' => '出错了'], $config->defaultMessages);
        self::assertArrayNotHasKey('success', $config->defaultMessages);
        self::assertArrayNotHasKey('fail', $config->defaultMessages);
    }

    public function testBundledMessageDefaultsAreUsedWhenNoBlockIsConfigured(): void
    {
        $config = ResponseConfig::fromArray();

        self::assertSame([200 => '操作成功', 500 => '操作失败'], $config->messages);
        self::assertSame([
            'success' => '操作成功',
            'error'   => '请求处理失败',
            'fail'    => '操作失败',
        ], $config->defaultMessages);
    }

    public function testMessageBlocksAndExceptionNodeShareTheSameReplaceSemantics(): void
    {
        $config = ResponseConfig::fromArray([
            'messages'       => [200 => '自定义成功'],
            'default_message' => ['error' => '出错了'],
            'exception'      => [
                'map' => [
                    ValidateException::class => ['code' => 422001],
                ],
            ],
        ]);

        self::assertSame([200 => '自定义成功'], $config->messages);
        self::assertSame(['error' => '出错了'], $config->defaultMessages);
        self::assertCount(1, $config->exception->map);
        self::assertArrayNotHasKey(\think\db\exception\ModelNotFoundException::class, $config->exception->map);
    }
}

enum StringBackedErrorCode: string
{
    case FAILED = 'failed';
}
