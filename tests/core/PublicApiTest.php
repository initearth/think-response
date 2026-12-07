<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\contract\Formatter;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/check-public-api.php';

/**
 * 公开 API 清单与文档表格的一致性门禁。
 */
final class PublicApiTest extends TestCase
{
    public function testCurrentTablesAreInSync(): void
    {
        self::assertSame([], \publicApiCollectErrors(dirname(__DIR__, 2)));
    }

    public function testItDetectsReadmeDrift(): void
    {
        $root = self::createRoot();
        try {
            self::replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'README.md',
                '`Initearth\\ThinkResponse\\Response`',
                '`Initearth\\ThinkResponse\\MissingResponse`'
            );
            $message = implode("\n", \publicApiCollectErrors($root));

            self::assertStringContainsString('README.md', $message);
            self::assertStringContainsString('不一致', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItDetectsApiIndexDrift(): void
    {
        $root = self::createRoot();
        try {
            self::replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'index.md',
                '统一响应服务',
                '已删除的服务'
            );
            $message = implode("\n", \publicApiCollectErrors($root));

            self::assertStringContainsString('docs/api/index.md', $message);
            self::assertStringContainsString('不一致', $message);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testItDetectsMissingPublicType(): void
    {
        $types = \publicApiTypes();
        $types[] = [
            'class'   => Formatter::class,
            'doc'     => 'docs/api/missing.md',
            'summary' => '缺失文档',
            'link'    => '',
        ];

        $message = implode("\n", \publicApiCollectErrors(dirname(__DIR__, 2), false, $types));

        self::assertStringContainsString('文档不存在：docs/api/missing.md', $message);
    }

    private static function createRoot(): string
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'think-response-public-api-' . bin2hex(random_bytes(6));
        $apiDir = $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api';
        mkdir($apiDir, 0777, true);
        copy(dirname(__DIR__, 2) . '/README.md', $root . DIRECTORY_SEPARATOR . 'README.md');
        $files = glob(dirname(__DIR__, 2) . '/docs/api/*.md');
        foreach ($files === false ? [] : $files as $file) {
            copy($file, $apiDir . DIRECTORY_SEPARATOR . basename($file));
        }

        return $root;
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
