<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use Initearth\ThinkResponse\Support\ResponseCode;
use Initearth\ThinkResponse\Support\Status;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;

final class MessageResolver
{
    public function __construct(private ResponseConfig $config)
    {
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

            $translated = ResponseCode::description($case, $this->config->locale);
            if ($translated !== null && $translated !== '') {
                return $translated;
            }
        }

        $messages = $this->config->messages();
        if (isset($messages[$code->value]) && is_string($messages[$code->value]) && $messages[$code->value] !== '') {
            return $messages[$code->value];
        }

        foreach ($this->config->enums as $enum) {
            $case = ResponseCode::case($enum, $code->value);
            if ($case === null) {
                continue;
            }

            $enumMessage = ResponseCode::enumDescription($case, $this->config->locale);
            if ($enumMessage !== null && $enumMessage !== '') {
                return $enumMessage;
            }
        }

        $defaults = $this->config->defaultMessages();
        $key      = $code->isSuccess() ? 'success' : 'fail';
        $fallback = $code->isSuccess() ? '操作成功' : '操作失败';
        $default  = is_string($defaults[$key] ?? null) && $defaults[$key] !== '' ? $defaults[$key] : $fallback;

        return Status::message(Status::httpPrefix($code->value), $default, $this->config->locale);
    }
}
