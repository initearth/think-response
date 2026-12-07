<?php

declare(strict_types=1);

/**
 * 覆盖率阈值校准建议。
 *
 * 用法：
 *   php tools/calibrate-coverage.php build/coverage.xml [余量]
 *
 * 输出一组建议阈值（实测覆盖率减去余量），供维护者按需上调门禁。
 * 该工具只输出建议，不参与门禁判定。
 */

require_once __DIR__ . '/check-coverage.php';

/**
 * @return array<string, float> 有采集到数据的指标 => 建议阈值
 */
function coverageSuggestedThresholds(string $xml, float $margin = 2.0): array
{
    $metrics = coverageAllMetricsFromXml($xml);
    if ($metrics === null) {
        throw new RuntimeException('无法从 Clover 报告读取覆盖率数据');
    }

    $suggestions = [];
    foreach (['statements', 'methods', 'conditionals'] as $name) {
        if (!isset($metrics[$name])) {
            throw new RuntimeException(sprintf('Clover 报告缺少 %s 指标', $name));
        }

        // 该指标没有采集到数据：给不出有意义的建议阈值。
        if ($metrics[$name]['total'] === 0) {
            continue;
        }

        $suggestions[$name] = max(0.0, floor(($metrics[$name]['percent'] - $margin) * 10) / 10);
    }

    return $suggestions;
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
$isMain = PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__;

if ($isMain) {
    // PHP 8.5 起 $argv 不再保证存在，取值统一走空数组兜底。
    $arguments = $argv ?? [];

    $path = $arguments[1] ?? 'build/coverage.xml';
    $margin = isset($arguments[2]) ? (float) $arguments[2] : 2.0;
    $xml = is_file($path) ? file_get_contents($path) : false;
    if ($xml === false) {
        fwrite(STDERR, sprintf("无法读取覆盖率报告：%s\n", $path));
        exit(1);
    }

    try {
        $metrics = coverageAllMetricsFromXml($xml);
        if ($metrics === null) {
            throw new RuntimeException('无法从 Clover 报告读取覆盖率数据');
        }

        $suggestions = coverageSuggestedThresholds($xml, $margin);

        $parts = [];
        foreach (['statements' => '语句', 'methods' => '方法', 'conditionals' => '条件'] as $name => $label) {
            if (($metrics[$name]['total'] ?? 0) === 0) {
                $parts[] = sprintf('%s未采集', $label);

                continue;
            }

            $parts[] = sprintf('%s %.2f%%', $label, $metrics[$name]['percent']);
        }

        $flags = [];
        foreach (['statements', 'methods', 'conditionals'] as $name) {
            if (isset($suggestions[$name])) {
                $flags[] = sprintf('--%s=%.1f', $name, $suggestions[$name]);
            }
        }

        echo sprintf(
            "覆盖率：%s\n建议阈值：%s\n",
            implode('，', $parts),
            $flags === [] ? '（无）' : implode(' ', $flags)
        );
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
}
