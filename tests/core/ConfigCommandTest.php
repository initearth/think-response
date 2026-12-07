<?php

declare(strict_types=1);

namespace tests\core;

use Initearth\ThinkResponse\command\ConfigCommand;
use Initearth\ThinkResponse\value\ResponseConfig;
use ReflectionProperty;
use tests\TestCase;
use think\console\Command;
use think\console\Output;

final class ConfigCommandTest extends TestCase
{
    public function testCommandShowsResolvedConfiguration(): void
    {
        $config = ResponseConfig::fromArray([
            'exception' => ['enable' => true, 'handler' => 'replace'],
        ]);

        $content = $this->render($config);

        self::assertStringContainsString('code_policy       : strict', $content);
        self::assertStringContainsString('exception         : enabled', $content);
        self::assertStringContainsString('exception_handler : replace', $content);
    }

    public function testCommandShowsDisabledExceptionByDefault(): void
    {
        $content = $this->render(ResponseConfig::fromArray());

        self::assertStringContainsString('exception         : disabled', $content);
        self::assertStringContainsString('exception_handler : auto', $content);
    }

    public function testCommandAlignsColonColumnAcrossAllRows(): void
    {
        $content = $this->render(ResponseConfig::fromArray());

        $positions = [];
        foreach (explode("\n", trim($content)) as $line) {
            $line = rtrim($line, "\r");
            if ($line === '') {
                continue;
            }

            self::assertMatchesRegularExpression('/^[a-z_]+ +: /', $line);
            $positions[] = strpos($line, ': ');
        }

        self::assertNotEmpty($positions);
        self::assertCount(1, array_unique($positions));
    }

    private function render(ResponseConfig $config): string
    {
        $command = new ConfigCommand($config);
        $output  = new Output('buffer');

        $property = new ReflectionProperty(Command::class, 'output');
        $property->setValue($command, $output);

        $command->handle();

        return $output->fetch();
    }
}
