<?php

declare(strict_types=1);

/**
 * 发版提版工具：把 CHANGELOG.md 的 Unreleased 段落提升为正式版本段。
 *
 * 用法：
 *   php tools/release-changelog.php 7.2.0 [2026-12-08]
 *
 * 提版后自动补齐版本链接、更新 Unreleased 链接，并同步 docs/changelog.md。
 */

require_once __DIR__ . '/sync-changelog.php';
require_once __DIR__ . '/validate-version.php';

function changelogPromoteUnreleased(string $root, string $version, string $date): void
{
    changelogAssertVersion($version);
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
        throw new InvalidArgumentException(sprintf('无效日期：%s', $date));
    }

    $changelog = str_replace(["\r\n", "\r"], "\n", changelogReadRoot($root));
    if (preg_match('/^## \[' . preg_quote($version, '/') . '\]/m', $changelog) === 1) {
        throw new RuntimeException(sprintf('CHANGELOG.md 已包含版本 %s', $version));
    }

    $pattern = '/(## \[Unreleased\]\R+)(.*?)(\R+## \[|\z)/s';
    $updated = preg_replace_callback(
        $pattern,
        static function (array $matches) use ($version, $date): string {
            $entries = trim($matches[2]);
            if ($entries === '' || str_starts_with($entries, '## [')) {
                throw new RuntimeException('Unreleased 段落为空，无法发布');
            }

            return "## [Unreleased]\n\n## [{$version}] - {$date}\n\n{$entries}" . $matches[3];
        },
        $changelog,
        1
    );
    if ($updated === null) {
        throw new RuntimeException('无法更新 CHANGELOG.md');
    }
    if ($updated === $changelog) {
        throw new RuntimeException('未找到 Unreleased 段落');
    }

    $unreleasedLink = "[Unreleased]: https://github.com/initearth/think-response/compare/v{$version}...HEAD";
    $replaced = preg_replace('/^\[Unreleased\]: .*$/m', $unreleasedLink, $updated);
    if ($replaced === null) {
        throw new RuntimeException('无法更新 CHANGELOG.md 的 Unreleased 链接。');
    }
    $updated = $replaced;

    // 新版本链接紧跟 Unreleased 链接，保持「最新在前」的既有顺序。
    $link = "[{$version}]: https://github.com/initearth/think-response/releases/tag/v{$version}";
    if (!str_contains($updated, $link)) {
        $position = strpos($updated, $unreleasedLink);
        if ($position === false) {
            $updated = rtrim($updated) . "\n" . $link . "\n";
        } else {
            $insertAt = $position + strlen($unreleasedLink);
            $updated  = substr($updated, 0, $insertAt) . "\n" . $link . substr($updated, $insertAt);
        }
    }

    $path = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'CHANGELOG.md';
    if (file_put_contents($path, $updated) === false) {
        throw new RuntimeException(sprintf('无法写入 %s', $path));
    }

    changelogSyncDocs($root);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
$isMain = PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__;

if ($isMain) {
    $version = $argv[1] ?? '';
    $date    = $argv[2] ?? date('Y-m-d');

    try {
        changelogPromoteUnreleased(dirname(__DIR__), $version, $date);
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }

    echo "Changelog released as v{$version}.\n";
}
