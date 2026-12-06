<?php

declare(strict_types=1);

/**
 * 版本号格式校验，供发版工具复用。
 *
 * 允许 X.Y.Z 与 X.Y.Z-预发布标识，不接受其它形态。
 */

function changelogAssertVersion(string $version): void
{
    if (preg_match('/\A\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?\z/', $version) !== 1) {
        throw new InvalidArgumentException(sprintf('无效版本号：%s', $version));
    }
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
$isMain = PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__;

if ($isMain) {
    $version = $argv[1] ?? '';
    try {
        changelogAssertVersion($version);
        echo $version . "\n";
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
}
