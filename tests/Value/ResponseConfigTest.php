<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Tests\Value;

use Initearth\ThinkResponse\Enums\CodePolicy;
use Initearth\ThinkResponse\Enums\HttpStatusPolicy;
use Initearth\ThinkResponse\Support\Formatting\FieldMapper;
use Initearth\ThinkResponse\Value\ResponseConfig;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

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
