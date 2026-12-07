<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting\message_source;

use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseContext;

/**
 * 消息来源：按请求上下文解析文案，未命中返回 null。
 *
 * @internal
 */
interface MessageSource
{
    public function resolve(Code $code, ResponseContext $context): ?string;
}
