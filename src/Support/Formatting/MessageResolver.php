<?php

declare(strict_types=1);

namespace Initearth\ThinkResponse\Support\Formatting;

use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkResponse\Support\ResponseCode;
use Initearth\ThinkResponse\Support\Status;
use Initearth\ThinkResponse\Value\Code;
use Initearth\ThinkResponse\Value\ResponseConfig;

final class MessageResolver
{
    /** @var array<string, string|null> */
    private array $cache = [];

    public function __construct(private ResponseConfig $config)
    {
    }

    public function resolve(Code $code, string $message, bool $failed): string
    {
        if ($message !== '') {
            return $message;
        }

        $langMessage = $this->langMessage($code->value);
        if ($langMessage !== null) {
            return $langMessage;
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
            if ($enumMessage !== null) {
                return $enumMessage;
            }
        }

        $defaults = $this->config->defaultMessages();
        $key      = $failed ? 'fail' : 'success';
        $fallback = $failed ? '操作失败' : '操作成功';
        $default  = is_string($defaults[$key] ?? null) && $defaults[$key] !== '' ? $defaults[$key] : $fallback;

        return Status::message(Status::httpPrefix($code->value), $default, $this->config->locale);
    }

    private function langMessage(int $code): ?string
    {
        if ($this->config->enums === []) {
            return null;
        }

        $locale   = $this->config->locale;
        $cacheKey = implode('|', [
            $code,
            implode(',', $this->config->enums),
            $locale,
            TranslationProviderRegistry::get()->cacheKey(),
        ]);

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        $message = null;

        foreach ($this->config->enums as $enum) {
            $case = ResponseCode::case($enum, $code);
            if ($case === null) {
                continue;
            }

            $message = ResponseCode::description($case, $locale);
            if ($message !== null && $message !== '') {
                break;
            }
        }

        if ($message !== null && $message !== '') {
            $this->cache[$cacheKey] = $message;
        }

        return $message;
    }
}
