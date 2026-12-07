<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\support\formatting\message_source\ChainMessageSource;
use Initearth\ThinkResponse\support\formatting\message_source\ConfigMessageSource;
use Initearth\ThinkResponse\support\formatting\message_source\EnumMessageSource;
use Initearth\ThinkResponse\support\formatting\message_source\LanguagePackMessageSource;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;

final readonly class MessageResolver
{
    private ChainMessageSource $chain;

    public function __construct(
        ResponseConfig $config,
        EnumLabeler $labels,
        private ResponseContext $context,
    ) {
        $this->chain = new ChainMessageSource([
            new EnumMessageSource($config, $labels),
            new ConfigMessageSource($config),
            new LanguagePackMessageSource($config, $labels),
        ]);
    }

    public function resolve(Code $code, string $message): string
    {
        if ($message !== '') {
            return $message;
        }

        return $this->chain->resolve($code, $this->context) ?? '请求处理失败';
    }
}
