<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\value\Code;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/check-api-docs.php';

/**
 * API 文档与代码签名的一致性门禁。
 */
final class ApiDocsTest extends TestCase
{
    public function testCurrentDocsAreInSync(): void
    {
        self::assertSame([], \collectApiDocErrors(dirname(__DIR__, 2)));
    }

    public function testItDetectsMissingMethodDocumentation(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInApiDoc($root, 'types.md', "public static function all(): array;\n", '');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('DefaultConfig::all()', $message);
            self::assertStringContainsString('未出现在', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItDetectsSignatureDrift(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInApiDoc(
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
            self::removeRoot($root);
        }
    }

    public function testItDetectsDefaultValueDrift(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInApiDoc($root, 'types.md', 'CodePolicy::STRICT', 'CodePolicy::COERCE');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('默认值漂移', $message);
            self::assertStringContainsString('Code::parse()', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItRequiresSmallEnumCases(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInApiDoc($root, 'types.md', '`NEVER`', '`NEVER_MODE`');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('ExceptionJsonMode 的枚举成员 NEVER 未出现', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItRejectsUnknownEnumCase(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInApiDoc($root, 'types.md', 'ResponseCode::SUCCESS', 'ResponseCode::NOT_A_REAL_CASE');
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('未知枚举成员 ResponseCode::NOT_A_REAL_CASE', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItDetectsReadmeSignatureDrift(): void
    {
        $root = self::createDocsRoot();

        try {
            self::replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'README.md',
                'public function success(mixed $data = null, string $message = \'\', BackedEnum|int $code = 200, array $headers = [], array $options = []): JsonResponse;',
                'public function success(mixed $data = null, string $message = \'\', int $code = 200, array $headers = [], array $options = []): JsonResponse;'
            );
            $message = implode("\n", \collectApiDocErrors($root));

            self::assertStringContainsString('Response::success()', $message);
            self::assertStringContainsString('README.md', $message);
        } finally {
            self::removeRoot($root);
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

    private static function createDocsRoot(): string
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'think-response-api-' . bin2hex(random_bytes(6));
        $apiDir = $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api';
        mkdir($apiDir, 0777, true);

        copy(dirname(__DIR__, 2) . '/README.md', $root . DIRECTORY_SEPARATOR . 'README.md');
        $files = glob(dirname(__DIR__, 2) . '/docs/api/*.md');
        foreach ($files === false ? [] : $files as $file) {
            copy($file, $apiDir . DIRECTORY_SEPARATOR . basename($file));
        }

        return $root;
    }

    private static function replaceInApiDoc(string $root, string $name, string $search, string $replace): void
    {
        self::replaceInFile(
            $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . $name,
            $search,
            $replace
        );
    }

    private static function replaceInFile(string $path, string $search, string $replace): void
    {
        $content = file_get_contents($path);
        self::assertIsString($content);
        self::assertStringContainsString($search, $content);
        file_put_contents($path, str_replace($search, $replace, $content));
    }

    private static function removeRoot(string $root): void
    {
        if (!is_dir($root)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isDir()) {
                rmdir($file->getPathname());
            } elseif ($file instanceof \SplFileInfo) {
                unlink($file->getPathname());
            }
        }

        rmdir($root);
    }
}
