<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\command;

use Initearth\ThinkResponse\value\ResponseConfig;
use think\console\Command;

final class ConfigCommand extends Command
{
    public function __construct(private readonly ResponseConfig $config)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $rows = [
            'code_policy'       => $this->config->codePolicy->value,
            'locale'            => $this->config->locale,
            'enum_output'       => $this->config->enumOutput->value,
            'enums'             => $this->config->enums === [] ? '-' : implode(', ', $this->config->enums),
            'exception'         => $this->config->exception->enable ? 'enabled' : 'disabled',
            'exception_handler' => $this->config->exception->handler->value,
            'exception_map'     => (string) count($this->config->exception->map),
        ];

        // 键列按最长键对齐，所有行的冒号落在同一列。
        $width = max(array_map(strlen(...), array_keys($rows)));

        foreach ($rows as $key => $value) {
            $this->output->writeln(sprintf('%-' . $width . 's : %s', $key, $value));
        }
    }

    protected function configure(): void
    {
        $this->setName('response:config')
            ->setDescription('Show the resolved think-response configuration.');
    }
}
