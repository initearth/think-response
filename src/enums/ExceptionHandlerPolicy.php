<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\enums;

/**
 * 异常处理器接管策略。
 *
 * AUTO    ：宿主未绑定 think\exception\Handle 时接管；宿主已绑定则跳过并记录告警（默认）
 * REPLACE ：始终接管，覆盖宿主已有绑定
 * SKIP    ：不接管，保留宿主原有处理器
 */
enum ExceptionHandlerPolicy: string
{
    case AUTO    = 'auto';
    case REPLACE = 'replace';
    case SKIP    = 'skip';
}
