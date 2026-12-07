<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/tools/public-api.php';

/**
 * @param class-string $class
 */
function publicApiShortName(string $class): string
{
    return (new ReflectionClass($class))->getShortName();
}

/**
 * 清单条目在表格里的显示名：默认用类短名，冲突时可显式指定。
 *
 * @param array{class: class-string, doc: string, summary: string, link: string, label?: string} $type
 */
function publicApiLabel(array $type): string
{
    return $type['label'] ?? publicApiShortName($type['class']);
}

/**
 * @param list<array{class: class-string, doc: string, summary: string, link: string, label?: string}> $types
 */
function publicApiReadmeTable(array $types): string
{
    $lines = ['| 类型 | FQCN |', '| --- | --- |'];
    foreach ($types as $type) {
        $lines[] = sprintf('| `%s` | `%s` |', publicApiLabel($type), $type['class']);
    }

    return implode("\n", $lines);
}

/**
 * @param list<array{class: class-string, doc: string, summary: string, link: string, label?: string}> $types
 */
function publicApiIndexTable(array $types): string
{
    $lines = ['| 类型 | FQCN | 说明 |', '| --- | --- | --- |'];
    foreach ($types as $type) {
        $label = $type['link'] === ''
            ? '`' . publicApiLabel($type) . '`'
            : '[' . publicApiLabel($type) . '](' . $type['link'] . ')';
        $lines[] = sprintf('| %s | `%s` | %s |', $label, $type['class'], $type['summary']);
    }

    return implode("\n", $lines);
}

function publicApiTableInContent(string $content, string $heading): ?string
{
    $pattern = '/' . preg_quote($heading, '/') . '\R\R(\|[^\r\n]*\|(?:\R\|[^\r\n]*\|)+)/';
    if (preg_match($pattern, $content, $matches) !== 1) {
        return null;
    }

    return $matches[1];
}

function publicApiReplaceTable(string $content, string $heading, string $table): string
{
    $current = publicApiTableInContent($content, $heading);
    if ($current === null) {
        return $content;
    }

    return str_replace($current, $table, $content);
}

/**
 * 校验公开类型清单与文档表格一致；`$sync` 为真时改写表格而不是报错。
 *
 * @param list<array{class: class-string, doc: string, summary: string, link: string, label?: string}>|null $types
 * @return list<string>
 */
function publicApiCollectErrors(string $root, bool $sync = false, ?array $types = null): array
{
    $types ??= publicApiTypes();
    $errors = [];

    foreach ($types as $type) {
        $class = $type['class'];
        if (!class_exists($class) && !interface_exists($class) && !trait_exists($class) && !enum_exists($class)) {
            $errors[] = sprintf('公开类型不存在：%s', $class);
            continue;
        }
        if (!is_file($root . '/' . $type['doc'])) {
            $errors[] = sprintf('公开类型 %s 的文档不存在：%s', $class, $type['doc']);
        }
    }

    $targets = [
        'README.md' => ['### 公开 API', publicApiReadmeTable($types)],
        'docs/api/index.md' => ['## 公开类型', publicApiIndexTable($types)],
    ];

    foreach ($targets as $relative => [$heading, $expected]) {
        $path = $root . '/' . $relative;
        $content = is_file($path) ? file_get_contents($path) : false;
        if ($content === false) {
            $errors[] = sprintf('无法读取文件：%s', $relative);
            continue;
        }

        if ($sync) {
            if (publicApiTableInContent($content, $heading) === null) {
                $errors[] = sprintf('%s 中找不到 “%s” 表格', $relative, $heading);
                continue;
            }
            if (file_put_contents($path, publicApiReplaceTable($content, $heading, $expected)) === false) {
                $errors[] = sprintf('无法写入文件：%s', $relative);
            }

            continue;
        }

        if (publicApiTableInContent($content, $heading) !== $expected) {
            $errors[] = sprintf('%s 的公开 API 表与 tools/public-api.php 不一致', $relative);
        }
    }

    return $errors;
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if (PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__) {
    // PHP 8.5 起 $argv 不再保证存在，取值统一走空数组兜底。
    $sync = in_array('--sync', $argv ?? [], true);
    $errors = publicApiCollectErrors(dirname(__DIR__), $sync);
    if ($errors !== []) {
        fwrite(STDERR, '公开 API 清单与文档不一致：' . "\n - " . implode("\n - ", $errors) . "\n");
        exit(1);
    }

    echo $sync ? "Public API tables synced.\n" : "Public API tables are in sync.\n";
}
