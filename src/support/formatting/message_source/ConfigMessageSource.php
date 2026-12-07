<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting\message_source;

use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;

/**
 * 按业务码配置的显式文案。
 *
 * @internal
 */
final readonly class ConfigMessageSource implements MessageSource
{
    public function __construct(private ResponseConfig $config)
    {
    }

    public function resolve(Code $code, ResponseContext $context): ?string
    {
        $message = $this->config->messages[$code->value] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }
}
