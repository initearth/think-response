<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\contract\Formatter;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/check-public-api.php';

/**
 * 公开 API 清单检查工具的自测。
 */
final class PublicApiTest extends TestCase
{
    public function testItDetectsReadmeDrift(): void
    {
        $root = $this->createRoot();
        try {
            $this->replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'README.md',
                '`Initearth\\ThinkResponse\\Response`',
                '`Initearth\\ThinkResponse\\MissingResponse`'
            );
            $message = implode("\n", \publicApiCollectErrors($root));

            self::assertStringContainsString('README.md', $message);
            self::assertStringContainsString('不一致', $message);
        } finally {
            $this->removeTempRoot($root);
        }
    }

    public function testItDetectsApiIndexDrift(): void
    {
        $root = $this->createRoot();
        try {
            $this->replaceInFile(
                $root . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'index.md',
                '统一响应服务',
                '已删除的服务'
            );
            $message = implode("\n", \publicApiCollectErrors($root));

            self::assertStringContainsString('docs/api/index.md', $message);
            self::assertStringContainsString('不一致', $message);
        } finally {
            $this->removeTempRoot($root);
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

        $message = implode("\n", \publicApiCollectErrors($this->root(), false, $types));

        self::assertStringContainsString('文档不存在：docs/api/missing.md', $message);
    }

    private function createRoot(): string
    {
        $root = $this->tempRoot('public-api', 'docs/api');
        copy($this->root() . '/README.md', $root . '/README.md');
        $files = glob($this->root() . '/docs/api/*.md');
        foreach ($files === false ? [] : $files as $file) {
            copy($file, $root . '/docs/api/' . basename($file));
        }

        return $root;
    }

    private function replaceInFile(string $path, string $search, string $replace): void
    {
        $content = file_get_contents($path);
        self::assertIsString($content);
        self::assertStringContainsString($search, $content);
        file_put_contents($path, str_replace($search, $replace, $content));
    }
}
