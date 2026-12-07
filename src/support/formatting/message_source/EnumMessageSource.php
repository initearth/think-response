<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting\message_source;

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;

/**
 * 已登记枚举的标签与描述。
 *
 * @internal
 */
final readonly class EnumMessageSource implements MessageSource
{
    public function __construct(
        private ResponseConfig $config,
        private EnumLabeler $labels,
    ) {
    }

    public function resolve(Code $code, ResponseContext $context): ?string
    {
        foreach ($this->config->enums as $enum) {
            $case = EnumLookup::case($enum, $code->value);
            if ($case === null) {
                continue;
            }

            $label = EnumLookup::label($case, $this->labels, $context->locale);
            if ($label !== null && trim($label) !== '') {
                return $label;
            }
        }

        return null;
    }
}
