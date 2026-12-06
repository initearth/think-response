<?php

declare(strict_types=1);

namespace tests\core;

use RuntimeException;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/release-changelog.php';

/**
 * CHANGELOG 同步门禁。
 *
 * 用例 1 直接断言真实仓库的 docs/changelog.md 与根 CHANGELOG.md 同步，
 * 任何只改根 CHANGELOG.md 而没跑 composer changelog:sync 的改动都会在此失败。
 */
final class ChangelogTest extends TestCase
{
    public function testDocsMirrorRootChangelog(): void
    {
        self::assertTrue(
            \changelogDocsInSync($this->root()),
            'docs/changelog.md 与 CHANGELOG.md 不同步，请运行 composer changelog:sync。'
        );
    }

    public function testDocsKeepsVitepressFrontmatter(): void
    {
        $content = (string) file_get_contents($this->root() . '/docs/changelog.md');

        self::assertStringStartsWith(
            "---\ntitle: 版本说明\ndescription: think-response 各版本的变更记录与升级提示。\n---\n",
            $content
        );
        self::assertStringContainsString('请勿直接编辑本页', $content);
    }

    public function testProjectionIsIdempotent(): void
    {
        self::assertSame(
            \changelogDocsContent($this->root()),
            \changelogDocsContent($this->root())
        );
    }

    public function testProjectionStripsChangelogHeading(): void
    {
        $root = self::createRoot("# Changelog\n\n## [Unreleased]\n\n- Item A\n");

        try {
            $content = \changelogDocsContent($root);

            self::assertStringNotContainsString('# Changelog', $content);
            self::assertStringContainsString('## [Unreleased]', $content);
            self::assertStringContainsString('- Item A', $content);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testProjectionRejectsMissingHeading(): void
    {
        $root = self::createRoot("## [Unreleased]\n\n- Item A\n");

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('CHANGELOG.md 首行必须是「# Changelog」。');
            \changelogDocsContent($root);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testProjectionNormalizesLineEndings(): void
    {
        $root = self::createRoot("# Changelog\r\n\r\n## [Unreleased]\r\n\r\n- Item A\r\n");

        try {
            $content = \changelogDocsContent($root);

            self::assertStringNotContainsString("\r", $content);
            self::assertStringContainsString("## [Unreleased]\n", $content);
        } finally {
            self::removeRoot($root);
        }
    }

    public function testPromotesUnreleasedAndSyncsDocs(): void
    {
        $root = self::createRoot(<<<'MD'
# Changelog

## [Unreleased]

### Added

- Item A

## [1.0.0] - 2026-12-04

### Added

- Initial

[Unreleased]: https://github.com/initearth/think-response/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/initearth/think-response/releases/tag/v1.0.0
MD);

        try {
            \changelogPromoteUnreleased($root, '1.1.0', '2026-12-05');

            $changelog = (string) file_get_contents($root . DIRECTORY_SEPARATOR . 'CHANGELOG.md');
            self::assertStringContainsString("## [Unreleased]\n\n## [1.1.0] - 2026-12-05", $changelog);
            self::assertStringContainsString('- Item A', $changelog);
            self::assertStringContainsString('compare/v1.1.0...HEAD', $changelog);
            self::assertStringContainsString(
                '[1.1.0]: https://github.com/initearth/think-response/releases/tag/v1.1.0',
                $changelog
            );
            self::assertTrue(\changelogDocsInSync($root));
        } finally {
            self::removeRoot($root);
        }
    }

    public function testRejectsEmptyUnreleased(): void
    {
        $root = self::createRoot(<<<'MD'
# Changelog

## [Unreleased]

## [1.0.0] - 2026-12-04

### Added

- Initial
MD);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Unreleased 段落为空');
            \changelogPromoteUnreleased($root, '1.1.0', '2026-12-05');
        } finally {
            self::removeRoot($root);
        }
    }

    public function testRejectsInvalidVersion(): void
    {
        $root = self::createRoot(<<<'MD'
# Changelog

## [Unreleased]

### Added

- Item A
MD);

        try {
            $this->expectException(\InvalidArgumentException::class);
            \changelogPromoteUnreleased($root, 'next', '2026-12-05');
        } finally {
            self::removeRoot($root);
        }
    }

    public function testRejectsAlreadyReleasedVersion(): void
    {
        $root = self::createRoot(<<<'MD'
# Changelog

## [Unreleased]

### Added

- Item A

## [1.1.0] - 2026-12-05

### Added

- Previous release
MD);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('已包含版本 1.1.0');
            \changelogPromoteUnreleased($root, '1.1.0', '2026-12-06');
        } finally {
            self::removeRoot($root);
        }
    }

    public function testSharedVersionValidatorAllowsPrerelease(): void
    {
        \changelogAssertVersion('1.2.3-beta.1');

        $this->expectException(\InvalidArgumentException::class);
        \changelogAssertVersion('next');
    }

    public function testEveryReleasedSectionHasLinkDefinition(): void
    {
        $changelog = (string) file_get_contents($this->root() . '/CHANGELOG.md');

        preg_match_all('/^## \[([^\]]+)\]/m', $changelog, $matches);
        self::assertNotEmpty($matches[1]);

        foreach ($matches[1] as $version) {
            self::assertMatchesRegularExpression(
                '/^\[' . preg_quote($version, '/') . ']:\s+\S+$/m',
                $changelog,
                $version
            );
        }
    }

    private static function createRoot(string $changelog): string
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'think-response-changelog-' . bin2hex(random_bytes(6));
        mkdir($root . DIRECTORY_SEPARATOR . 'docs', 0777, true);
        file_put_contents($root . DIRECTORY_SEPARATOR . 'CHANGELOG.md', $changelog);

        return $root;
    }

    private static function removeRoot(string $root): void
    {
        $docs = $root . DIRECTORY_SEPARATOR . 'docs';
        $files = glob($docs . DIRECTORY_SEPARATOR . '*');
        foreach ($files === false ? [] : $files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($docs);
        unlink($root . DIRECTORY_SEPARATOR . 'CHANGELOG.md');
        rmdir($root);
    }
}
