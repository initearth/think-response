<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\support\formatting;

use BackedEnum;
use Initearth\ThinkEnums\enums\HttpStatusCode;
use Initearth\ThinkResponse\contract\EnumLabeler;
use Initearth\ThinkResponse\enums\ResponseStatus;
use Initearth\ThinkResponse\support\EnumLookup;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;

final readonly class MessageResolver
{
    public function __construct(
        private ResponseConfig $config,
        private EnumLabeler $labels,
    ) {
    }

    public function resolve(Code $code, string $message): string
    {
        if ($message !== '') {
            return $message;
        }

        /** @var list<BackedEnum> $cases */
        $cases = [];
        foreach ($this->config->enums as $enum) {
            $case = EnumLookup::case($enum, $code->value);
            if ($case !== null) {
                $cases[] = $case;

                $translated = EnumLookup::label($case, $this->labels, $this->config->locale);
                if ($translated !== null && trim($translated) !== '') {
                    return $translated;
                }
            }
        }

        $messages = $this->config->messages;
        if (isset($messages[$code->value]) && is_string($messages[$code->value]) && $messages[$code->value] !== '') {
            return $messages[$code->value];
        }

        foreach ($cases as $case) {
            $enumMessage = EnumLookup::enumDescription($case, $this->labels, $this->config->locale);
            if ($enumMessage !== null && $enumMessage !== '') {
                return $enumMessage;
            }
        }

        $defaults = $this->config->defaultMessages;
        $key      = $code->status->value;
        // ResponseStatus::MESSAGES 与枚举成员一一对应，缺失时由 PHPStan 拦截。
        $fallback = ResponseStatus::MESSAGES[$code->status->name];
        $default  = is_string($defaults[$key] ?? null) && $defaults[$key] !== '' ? $defaults[$key] : $fallback;

        $httpStatus = Code::httpStatus($code->value);

        // 1xx 是协议级状态码，不承载业务语义，不作为提示语来源；
        // 否则 100001 这类业务码会返回「继续」。
        if ($httpStatus < 200) {
            return $default;
        }

        return $this->message($httpStatus, $default);
    }

    /**
     * 按 HTTP 状态码解析提示语。
     *
     * 优先级：语言包文案 > 上游 HttpStatusCode 内置文案 > 默认兜底。
     */
    private function message(int $httpStatus, string $default): string
    {
        $status = HttpStatusCode::tryFrom($httpStatus);
        if ($status !== null) {
            $translated = EnumLookup::label($status, $this->labels, $this->config->locale);
            if ($translated !== null && trim($translated) !== '') {
                return $translated;
            }

            // 内置文案直接取自上游 HttpStatusCode::MESSAGES，本包不再维护副本。
            $builtIn = HttpStatusCode::MESSAGES[$status->name] ?? null;
            if ($builtIn !== null) {
                return $builtIn;
            }
        }

        return $default !== '' ? $default : '请求处理失败';
    }
}
