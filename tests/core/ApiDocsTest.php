<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\value\Code;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/check-api-docs.php';

/**
 * API 文档检查工具的自测。
 */
final class ApiDocsTest extends TestCase
{
    public function testItDetectsMissingMethodDocumentation(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInApiDoc($root, 'types.md', "public static function all(): array;\n", '');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('DefaultConfig::all()', $message);
            self::assertStringContainsString('未出现在', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItDetectsSignatureDrift(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInApiDoc(
                $root,
                'types.md',
                'public static function isValid(int $code): bool;',
                'public static function isValid(string $code): bool;'
            );
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('Code::isValid()', $message);
            self::assertStringContainsString('isValid(string $code): bool', $message);
            self::assertStringContainsString('签名漂移', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItDetectsDefaultValueDrift(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInApiDoc($root, 'types.md', 'CodePolicy::STRICT', 'CodePolicy::COERCE');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('默认值漂移', $message);
            self::assertStringContainsString('Code::parse()', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItRequiresSmallEnumCases(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInApiDoc($root, 'types.md', '`NEVER`', '`NEVER_MODE`');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('ExceptionJsonMode 的枚举成员 NEVER 未出现', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItRejectsUnknownEnumCase(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInApiDoc($root, 'types.md', 'ResponseCode::SUCCESS', 'ResponseCode::NOT_A_REAL_CASE');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('未知枚举成员 ResponseCode::NOT_A_REAL_CASE', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItDetectsReadmeSignatureDrift(): void
    {
        $root = $this->createDocsRoot();

        try {
            $this->replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'README.md',
                'public function success(mixed $data = null, string $message = \'\', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;',
                'public function success(mixed $data = null, string $message = \'\', int $code = 200, array $headers = [], array $options = []): JsonResponse;'
            );
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('Response::success()', $message);
            self::assertStringContainsString('README.md', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItNormalizesSelfReturnType(): void
    {
        // PHP 8.5 起 ReflectionMethod::getReturnType() 会把 self 解析为真实类名，
        // 归一后各 PHP 版本得到同一份签名。
        $method = new \ReflectionMethod(Code::class, 'parse');

        self::assertStringEndsWith(': Code', \apiDocReflectionSignature($method));
        self::assertSame('Code', \apiDocResolveSelfType('self', Code::class));
    }

    private function createDocsRoot(): string
    {
        $root = $this->tempRoot('api-docs', 'docs/api');
        copy($this->root() . '/README.md', $root . '/README.md');
        $files = glob($this->root() . '/docs/api/*.md');
        foreach ($files === false ? [] : $files as $file) {
            copy($file, $root . '/docs/api/' . basename($file));
        }

        return $root;
    }

    private function replaceInApiDoc(string $root, string $name, string $search, string $replace): void
    {
        $this->replaceInFile(
            $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . $name,
            $search,
            $replace
        );
    }

    private function replaceInFile(string $path, string $search, string $replace): void
    {
        $content = file_get_contents($path);
        self::assertIsString($content);
        self::assertStringContainsString($search, $content);
        file_put_contents($path, str_replace($search, $replace, $content));
    }
}
