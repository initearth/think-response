<?php

declare(strict_types=1);

/**
 * Clover 覆盖率报告校验。
 *
 * 用法：
 *   php tools/check-coverage.php build/coverage.xml [--statements=80] [--methods=70] [--conditionals=50]
 *
 * 只校验语句覆盖率时可直接传数字：php tools/check-coverage.php build/coverage.xml 80
 */

/**
 * @return array<string, array{total: int, covered: int, percent: float}>|null
 */
function coverageAllMetricsFromXml(string $xml): ?array
{
    if (preg_match('/<metrics\b([^>]*)>/', $xml, $matches) !== 1) {
        return null;
    }

    preg_match_all('/([A-Za-z_]+)="([^"]*)"/', $matches[1], $attributes, PREG_SET_ORDER);
    $values = [];
    foreach ($attributes as $attribute) {
        $values[$attribute[1]] = $attribute[2];
    }

    $keys = [
        'statements' => ['statements', 'coveredstatements'],
        'methods' => ['methods', 'coveredmethods'],
        'conditionals' => ['conditionals', 'coveredconditionals'],
    ];

    $metrics = [];
    foreach ($keys as $name => [$totalKey, $coveredKey]) {
        if (!isset($values[$totalKey], $values[$coveredKey])) {
            continue;
        }

        $total = (int) $values[$totalKey];
        $covered = (int) $values[$coveredKey];
        if ($total < 0 || $covered < 0 || $covered > $total) {
            return null;
        }

        $metrics[$name] = [
            'total' => $total,
            'covered' => $covered,
            'percent' => $total === 0 ? 100.0 : round($covered / $total * 100, 2),
        ];
    }

    return $metrics === [] ? null : $metrics;
}

/**
 * @return array{total: int, covered: int, percent: float}|null
 */
function coverageMetricsFromXml(string $xml): ?array
{
    return coverageAllMetricsFromXml($xml)['statements'] ?? null;
}

/**
 * @return array{statements: float, methods: float, conditionals: float}
 */
function coverageDefaultThresholds(): array
{
    return [
        'statements' => 80.0,
        'methods' => 70.0,
        'conditionals' => 50.0,
    ];
}

function coverageMetricLabel(string $name): string
{
    return match ($name) {
        'statements' => '语句',
        'methods' => '方法',
        'conditionals' => '条件',
        default => $name,
    };
}

/**
 * @param list<string> $arguments
 * @return array{statements: float, methods: float, conditionals: float}
 */
function coverageParseThresholdArguments(array $arguments): array
{
    $thresholds = coverageDefaultThresholds();
    foreach ($arguments as $argument) {
        if (is_numeric($argument)) {
            $thresholds['statements'] = (float) $argument;

            continue;
        }

        if (preg_match('/^--(statements|methods|conditionals)=(.+)$/', $argument, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('未知参数：%s', $argument));
        }

        $value = (float) $matches[2];
        if ($value < 0 || $value > 100) {
            throw new InvalidArgumentException(sprintf('%s 阈值必须在 0 到 100 之间', $matches[1]));
        }

        $thresholds[$matches[1]] = $value;
    }

    return $thresholds;
}

/**
 * @param float|array<string, float> $thresholds
 */
function coverageCheckXml(string $xml, float|array $thresholds): string
{
    $metrics = coverageAllMetricsFromXml($xml);
    if ($metrics === null) {
        throw new RuntimeException('无法从 Clover 报告读取覆盖率数据');
    }

    $thresholds = is_array($thresholds) ? $thresholds : ['statements' => $thresholds];
    $summaries = [];
    $failures = [];
    foreach ($thresholds as $name => $threshold) {
        if (!isset($metrics[$name])) {
            continue;
        }

        $metric = $metrics[$name];
        $label = coverageMetricLabel($name);
        $summaries[] = sprintf(
            '%s %.2f%% (%d/%d) / %.2f%%',
            $label,
            $metric['percent'],
            $metric['covered'],
            $metric['total'],
            $threshold
        );

        if ($metric['percent'] < $threshold) {
            $failures[] = sprintf(
                '%s覆盖率 %.2f%% 低于阈值 %.2f%%（%d/%d）',
                $label,
                $metric['percent'],
                $threshold,
                $metric['covered'],
                $metric['total']
            );
        }
    }

    if ($failures !== []) {
        throw new RuntimeException(implode('；', $failures));
    }

    return sprintf('Coverage %s', implode(', ', $summaries));
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
$isMain = PHP_SAPI === 'cli' && is_string($script) && realpath($script) === __FILE__;

if ($isMain) {
    $path = $argv[1] ?? 'build/coverage.xml';
    $xml = is_file($path) ? file_get_contents($path) : false;
    if ($xml === false) {
        fwrite(STDERR, sprintf("无法读取覆盖率报告：%s\n", $path));
        exit(1);
    }

    try {
        $thresholds = coverageParseThresholdArguments(array_slice($argv, 2));
        echo coverageCheckXml($xml, $thresholds) . "\n";
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
}
