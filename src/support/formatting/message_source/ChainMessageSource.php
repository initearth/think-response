<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting\message_source;

use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseContext;

/**
 * 按顺序串联消息来源，首个命中即返回。
 *
 * @internal
 */
final readonly class ChainMessageSource implements MessageSource
{
    /** @param list<MessageSource> $sources */
    public function __construct(private array $sources)
    {
    }

    public function resolve(Code $code, ResponseContext $context): ?string
    {
        foreach ($this->sources as $source) {
            $message = $source->resolve($code, $context);
            if ($message !== null && $message !== '') {
                return $message;
            }
        }

        return null;
    }
}
