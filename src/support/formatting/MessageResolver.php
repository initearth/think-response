<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use Initearth\ThinkEnums\support\contracts\TranslationProvider;
use Initearth\ThinkEnums\support\i18n\EnumDescriptionResolver;
use Initearth\ThinkEnums\support\key\EnumTranslationKey;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\ResponseCode;
use Initearth\ThinkResponse\support\Status;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;

final readonly class MessageResolver
{
    public function __construct(
        private ResponseConfig $config,
        private TranslationProvider $translations,
        private EnumDescriptionResolver $descriptions,
    ) {
    }

    public function resolve(Code $code, string $message): string
    {
        if ($message !== '') {
            return $message;
        }

        foreach ($this->config->enums as $enum) {
            $case = ResponseCode::case($enum, $code->value);
            if ($case === null) {
                continue;
            }

            $translated = $this->translations->translate(EnumTranslationKey::forCase($case, $this->config->locale));
            if ($translated !== null && trim($translated) !== '') {
                return $translated;
            }
        }

        $messages = $this->config->messages;
        if (isset($messages[$code->value]) && is_string($messages[$code->value]) && $messages[$code->value] !== '') {
            return $messages[$code->value];
        }

        foreach ($this->config->enums as $enum) {
            $case = ResponseCode::case($enum, $code->value);
            if ($case === null) {
                continue;
            }

            $enumMessage = ResponseCode::enumDescription($case, $this->descriptions, $this->config->locale);
            if ($enumMessage !== null && $enumMessage !== '') {
                return $enumMessage;
            }
        }

        $defaults = $this->config->defaultMessages;
        $key      = $code->status->value;
        $fallback = match ($code->status) {
            ResponseStatus::Success => '操作成功',
            ResponseStatus::Error   => '请求处理失败',
            ResponseStatus::Fail    => '操作失败',
        };
        $default  = is_string($defaults[$key] ?? null) && $defaults[$key] !== '' ? $defaults[$key] : $fallback;

        return Status::message(
            Status::httpPrefix($code->value),
            $this->translations,
            $default,
            $this->config->locale
        );
    }
}
