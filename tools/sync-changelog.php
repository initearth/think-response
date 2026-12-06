<?php

declare(strict_types=1);

/**
 * CHANGELOG.md → docs/changelog.md 同步工具。
 *
 * docs/changelog.md 是根 CHANGELOG.md 的确定性投影：固定的 VitePress 头部
 * 加上去掉根文件首行标题后的全部正文。根 CHANGELOG.md 是唯一事实源，
 * docs/changelog.md 不得手工编辑。
 *
 * 用法：
 *   php tools/sync-changelog.php           写入 docs/changelog.md
 *   php tools/sync-changelog.php --check   只校验，未同步时以退出码 1 失败
 */

function changelogReadRoot(string $root): string
{
    $path = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'CHANGELOG.md';
    $content = is_file($path) ? file_get_contents($path) : false;
    if ($content === false) {
        throw new RuntimeException(sprintf('无法读取 %s', $path));
    }

    return $content;
}

function changelogDocsPath(string $root): string
{
    return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'changelog.md';
}

/**
 * 根 CHANGELOG.md → docs/changelog.md 全文投影（纯函数）。
 */
function changelogDocsContent(string $root): string
{
    $content = str_replace(["\r\n", "\r"], "\n", changelogReadRoot($root));

    $body = preg_replace('/\A#\s+Changelog\s*\R+/', '', $content);
    if ($body === null) {
        throw new RuntimeException('无法解析 CHANGELOG.md 的首行标题。');
    }
    if ($body === $content) {
        throw new RuntimeException('CHANGELOG.md 首行必须是「# Changelog」。');
    }

    return implode("\n", [
        '---',
        'title: 版本说明',
        'description: think-response 各版本的变更记录与升级提示。',
        '---',
        '',
        '# 版本说明',
        '',
        '> 内容来自仓库根目录 [CHANGELOG.md](https://github.com/initearth/think-response/blob/main/CHANGELOG.md)，请勿直接编辑本页。',
        '',
        rtrim(ltrim($body)),
        '',
    ]);
}

/**
 * 原子写入：先写临时文件再改名替换，避免中断留下半截文件。
 */
function changelogSyncDocs(string $root): void
{
    $path = changelogDocsPath($root);
    $tmp  = $path . '.tmp';

    if (file_put_contents($tmp, changelogDocsContent($root)) === false) {
        throw new RuntimeException(sprintf('无法写入 %s', $tmp));
    }

    if (!rename($tmp, $path)) {
        if (is_file($tmp)) {
            unlink($tmp);
        }

        throw new RuntimeException(sprintf('无法替换 %s', $path));
    }
}

/**
 * docs/changelog.md 是否与根 CHANGELOG.md 同步。
 */
function changelogDocsInSync(string $root): bool
{
    $path = changelogDocsPath($root);
    $content = is_file($path) ? file_get_contents($path) : false;
    if ($content === false) {
        return false;
    }

    return str_replace(["\r\n", "\r"], "\n", $content) === changelogDocsContent($root);
}

/**
 * 首个差异所在行号；完全一致时返回 null。
 */
function changelogFirstDifferenceLine(string $root): ?int
{
    $path = changelogDocsPath($root);
    $current = is_file($path) ? file_get_contents($path) : false;
    if ($current === false) {
        return null;
    }

    $left  = explode("\n", str_replace(["\r\n", "\r"], "\n", $current));
    $right = explode("\n", changelogDocsContent($root));

    $max = max(count($left), count($right));
    for ($index = 0; $index < $max; $index++) {
        if (($left[$index] ?? null) !== ($right[$index] ?? null)) {
            return $index + 1;
        }
    }

    return null;
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
$isMain = PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__;

if ($isMain) {
    $root = dirname(__DIR__);

    if (in_array('--check', $argv ?? [], true)) {
        if (!changelogDocsInSync($root)) {
            $line = changelogFirstDifferenceLine($root);
            fwrite(STDERR, sprintf(
                "docs/changelog.md 与 CHANGELOG.md 不同步%s。\n请运行 composer changelog:sync；若你手工改过 docs/changelog.md，改动会被覆盖。\n",
                $line === null ? '' : sprintf('（首个差异在第 %d 行）', $line)
            ));
            exit(1);
        }

        echo "Docs changelog is in sync.\n";

        return;
    }

    changelogSyncDocs($root);
    echo "Docs changelog synced.\n";
}
