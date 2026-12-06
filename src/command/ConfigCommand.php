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

    protected function configure(): void
    {
        $this->setName('response:config')
            ->setDescription('Show the resolved think-response configuration.');
    }

    public function handle(): void
    {
        $this->output->writeln(sprintf('code_policy   : %s', $this->config->codePolicy->value));
        $this->output->writeln(sprintf('locale        : %s', $this->config->locale));
        $this->output->writeln(sprintf('enum_output   : %s', $this->config->enumOutput->value));
        $this->output->writeln(sprintf(
            'enums         : %s',
            $this->config->enums === [] ? '-' : implode(', ', $this->config->enums)
        ));
        $this->output->writeln(sprintf('exception     : %s', $this->config->exception->enable ? 'enabled' : 'disabled'));
        $this->output->writeln(sprintf('exception_handler: %s', $this->config->exception->handler->value));
        $this->output->writeln(sprintf('exception_map : %d', count($this->config->exception->map)));
    }
}
