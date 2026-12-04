<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support;

use think\App;
use think\View as ThinkView;

final class TemplateView extends ThinkView
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(App $app, private readonly array $config)
    {
        parent::__construct($app);
    }

    #[\Override]
    public function getDefaultDriver(): string
    {
        return 'think';
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    protected function resolveConfig(string $name): array
    {
        return $this->config;
    }
}
