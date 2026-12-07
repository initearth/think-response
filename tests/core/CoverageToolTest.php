<?php

declare(strict_types=1);

namespace tests\core;

use InvalidArgumentException;
use RuntimeException;
use tests\TestCase;

require_once dirname(__DIR__, 2) . '/tools/check-coverage.php';

/**
 * 覆盖率门禁工具的解析与判定逻辑。
 */
final class CoverageToolTest extends TestCase
{
    public function testReadsProjectLevelMetricsInsteadOfFirstFile(): void
    {
        $metrics = \coverageAllMetricsFromXml($this->clover(100, 80, 20, 15));

        self::assertNotNull($metrics);
        self::assertSame(100, $metrics['statements']['total']);
        self::assertSame(80, $metrics['statements']['covered']);
        self::assertSame(80.0, $metrics['statements']['percent']);
        self::assertSame(20, $metrics['methods']['total']);
        self::assertSame(15, $metrics['methods']['covered']);
        self::assertSame(75.0, $metrics['methods']['percent']);
    }

    public function testReportsUncollectedMetricsAsSkipped(): void
    {
        $result = \coverageCheckXml($this->clover(100, 80, 20, 15, 0, 0), [
            'statements' => 50.0,
            'methods'    => 50.0,
            'conditionals' => 50.0,
        ]);

        self::assertStringContainsString('语句 80.00%', $result);
        self::assertStringContainsString('条件 未采集（跳过）', $result);
    }

    public function testPassesWhenCoverageIsAboveThreshold(): void
    {
        $result = \coverageCheckXml($this->clover(100, 80, 20, 15), ['statements' => 70.0]);

        self::assertStringContainsString('语句 80.00% (80/100) / 70.00%', $result);
    }

    public function testFailsWhenCoverageIsBelowThreshold(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('语句覆盖率 80.00% 低于阈值 90.00%（80/100）');

        \coverageCheckXml($this->clover(100, 80, 20, 15), ['statements' => 90.0]);
    }

    public function testRejectsUnparsableReport(): void
    {
        self::assertNull(\coverageAllMetricsFromXml('<coverage>not xml'));
    }

    public function testParsesThresholdArguments(): void
    {
        $thresholds = \coverageParseThresholdArguments(['--statements=88.5', '--methods=66', '--conditionals=40']);

        self::assertSame(88.5, $thresholds['statements']);
        self::assertSame(66.0, $thresholds['methods']);
        self::assertSame(40.0, $thresholds['conditionals']);

        $positional = \coverageParseThresholdArguments(['75']);

        self::assertSame(75.0, $positional['statements']);
    }

    public function testRejectsInvalidThresholdArguments(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('未知参数：--unknown=1');

        \coverageParseThresholdArguments(['--unknown=1']);
    }

    public function testRejectsOutOfRangeThreshold(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('statements 阈值必须在 0 到 100 之间');

        \coverageParseThresholdArguments(['--statements=120']);
    }

    public function testRejectsOutOfRangePositionalThreshold(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('statements 阈值必须在 0 到 100 之间');

        \coverageParseThresholdArguments(['120']);
    }

    /**
     * 构造一份 Clover 报告：文件级 metrics 刻意与项目级不同，
     * 用于确认解析器取的是项目汇总而不是首个文件。
     */
    private function clover(
        int $statements,
        int $coveredStatements,
        int $methods,
        int $coveredMethods,
        int $conditionals = 0,
        int $coveredConditionals = 0
    ): string {
        $fileMetrics = sprintf(
            '<metrics loc="10" ncloc="8" classes="1" methods="1" coveredmethods="1"'
            . ' conditionals="0" coveredconditionals="0" statements="4" coveredstatements="4"'
            . ' elements="5" coveredelements="5"/>'
        );

        $projectMetrics = sprintf(
            '<metrics files="1" loc="100" ncloc="80" classes="1" methods="%d" coveredmethods="%d"'
            . ' conditionals="%d" coveredconditionals="%d" statements="%d" coveredstatements="%d"'
            . ' elements="%d" coveredelements="%d"/>',
            $methods,
            $coveredMethods,
            $conditionals,
            $coveredConditionals,
            $statements,
            $coveredStatements,
            $methods + $conditionals + $statements,
            $coveredMethods + $coveredConditionals + $coveredStatements
        );

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <coverage generated="1700000000">
          <project timestamp="1700000000">
            <package name="Initearth\\ThinkResponse">
              <file name="src/Foo.php">
                <class name="Foo" namespace="Initearth\\ThinkResponse">
                  {$fileMetrics}
                </class>
                {$fileMetrics}
              </file>
            </package>
            {$projectMetrics}
          </project>
        </coverage>
        XML;
    }
}
