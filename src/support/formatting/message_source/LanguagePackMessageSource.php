<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting\message_source;

use Initearth\ThinkEnums\contract\EnumLabeler;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use Initearth\ThinkResponse\value\ResponseContext;

/**
 * 默认语言包数据：HTTP 状态文案与按状态分组的兜底文案。
 *
 * @internal
 */
final readonly class LanguagePackMessageSource implements MessageSource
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

            $description = EnumLookup::enumDescription($case, $this->labels, $context->locale);
            if ($description !== null && $description !== '') {
                return $description;
            }
        }

        $default = $this->defaultMessage($code, $context);

        // 1xx 是协议级状态码，不承载业务语义，不作为提示语来源；
        // 否则 100001 这类业务码会返回「继续」。
        if (Code::httpStatus($code->value) < 200) {
            return $default;
        }

        $status = HttpStatusCode::tryFrom(Code::httpStatus($code->value));
        if ($status !== null) {
            $label = EnumLookup::label($status, $this->labels, $context->locale);
            if ($label !== null && trim($label) !== '') {
                return $label;
            }

            $builtIn = HttpStatusCode::defaultMessages($context->locale)[$status->name] ?? null;
            if (is_string($builtIn) && $builtIn !== '') {
                return $builtIn;
            }
        }

        return $default;
    }

    private function defaultMessage(Code $code, ResponseContext $context): ?string
    {
        $configured = $this->config->defaultMessages[$code->status->value] ?? null;
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $builtIn = ResponseStatus::defaultMessages($context->locale)[$code->status->name] ?? null;

        return is_string($builtIn) && $builtIn !== '' ? $builtIn : null;
    }
}
